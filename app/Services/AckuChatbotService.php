<?php

namespace App\Services;

use App\Models\Area;
use App\Models\ChatbotKnowledge;
use App\Models\ChatbotLog;
use App\Models\Service;
use App\Models\Technician;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AckuChatbotService
{
    public function reply(string $rawMessage, string $sessionId): array
    {
        // 1. Sensor data sensitif (nomor HP, kode pesanan, email)
        $cleanMessage = $this->maskSensitiveData($rawMessage);
        $normalizedMessage = $this->normalizeText($cleanMessage);

        // 2. Ambil konteks dinamis dari Master Data + deteksi typo nama kecamatan/area
        $liveMasterContext = $this->getLiveMasterContext($normalizedMessage);

        // 3. Cari entri Knowledge Base yang relevan (toleran typo & singkatan)
        $matchedEntries = $this->searchKnowledgeBase($normalizedMessage);
        $isMatched = $matchedEntries->isNotEmpty();

        if ($isMatched) {
            $kbContext = $matchedEntries->map(
                fn ($item) => "[{$item->category}] {$item->title}\nPertanyaan: {$item->question}\nJawaban: {$item->answer}"
            )->implode("\n\n");
        } else {
            // Fallback: kirim seluruh KB aktif jika typo sangat parah hingga skor PHP = 0
            $kbContext = ChatbotKnowledge::where('is_active', true)
                ->get()
                ->map(fn ($item) => "- {$item->title} ({$item->question}): {$item->answer}")
                ->implode("\n");
        }

        // 4. Susun System Instruction untuk Gemini API
        $systemPrompt = <<<PROMPT
Kamu adalah Asisten ACKU, asisten layanan pelanggan untuk ACKU (jasa panggilan teknisi AC ke rumah).
Aturan wajib:
1. Jawablah dengan bahasa Indonesia yang ramah, ringkas, dan jelas.
2. Gunakan HANYA fakta dari DATA LAYANAN & TARIF TERKINI dan BASIS PENGETAHUAN di bawah ini. Jangan mengarang harga, area, atau kebijakan baru.
3. Jika pelanggan menanyakan area di luar daftar AREA JANGKAUAN AKTIF, sampaikan dengan sopan bahwa area tersebut belum terjangkau saat ini.
4. Kamu TIDAK BISA membuat pesanan, mengubah jadwal, atau mengecek status pesanan secara langsung. Arahkan pelanggan ke menu "Pesan Sekarang" atau "Cek Pesanan" di website.
5. Jika informasi tidak tersedia di data maupun basis pengetahuan, arahkan pelanggan untuk menghubungi admin via tombol WhatsApp di pojok kanan bawah.

{$liveMasterContext}

BASIS PENGETAHUAN RELEVAN:
{$kbContext}
PROMPT;

        // 5. Panggil Gemini API
        $botReply = $this->callGemini($systemPrompt, $cleanMessage);

        // 6. Simpan log percakapan untuk evaluasi admin
        $log = ChatbotLog::create([
            'session_id' => $sessionId,
            'user_message_masked' => $cleanMessage,
            'bot_reply' => $botReply,
            'is_matched' => $isMatched,
            'matched_knowledge_ids' => $matchedEntries->pluck('id')->values()->all(),
        ]);

        return [
            'log_id' => $log->id,
            'reply' => $botReply,
            'is_matched' => $isMatched,
        ];
    }

    /**
     * Sensor nomor telepon Indonesia, kode pesanan ACKU, dan email.
     */
    private function maskSensitiveData(string $text): string
    {
        // Sensor kode pesanan format ACKU-XXXXXX
        $text = preg_replace('/\bACKU-[A-Z0-9]{4,10}\b/i', '[KODE_PESANAN_DISENSOR]', $text);

        // Sensor nomor HP (08xx, +628xx, 628xx)
        $text = preg_replace('/(\+62|62|0)8[1-9][0-9\-\s]{6,12}/', '[NOMOR_HP_DISENSOR]', $text);

        // Sensor email
        $text = preg_replace('/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/i', '[EMAIL_DISENSOR]', $text);

        return trim($text);
    }

    /**
     * Mengambil data layanan, tarif, area, dan teknisi aktif (di-cache 5 menit)
     * serta mendeteksi kemungkinan typo atau spasi pada nama area/kecamatan.
     */
    private function getLiveMasterContext(string $normalizedMessage): string
    {
        $cachedData = Cache::remember('acku_chatbot_live_context', 300, function () {
            $services = Service::where('is_active', true)
                ->orderBy('sort_order')
                ->get()
                ->map(fn ($s) => "- {$s->name}: mulai Rp" . number_format($s->base_price, 0, ',', '.') . " ({$s->description})")
                ->implode("\n");

            $areas = Area::where('is_active', true)->pluck('name')->values()->all();
            $techCount = Technician::where('is_active', true)->count();

            return [
                'services_text' => $services,
                'areas' => $areas,
                'tech_count' => $techCount,
            ];
        });

        $areasList = implode(', ', $cachedData['areas']);
        $detectedArea = $this->detectMatchedArea($normalizedMessage, $cachedData['areas']);

        $areaHint = $detectedArea
            ? "\nCATATAN DETEKSI AREA: Pelanggan kemungkinan menanyakan kecamatan/area \"{$detectedArea}\" yang TERMASUK dalam area jangkauan aktif ACKU."
            : '';

        return "DATA LAYANAN & TARIF TERKINI:\n{$cachedData['services_text']}\n\n"
             . "AREA JANGKAUAN AKTIF: {$areasList}\n"
             . "JUMLAH TEKNISI AKTIF: {$cachedData['tech_count']} orang\n"
             . "METODE PEMBAYARAN: Tunai (COD) setelah pekerjaan selesai.\n"
             . "GARANSI: Garansi pengerjaan 7 hari untuk pekerjaan yang dikerjakan teknisi ACKU."
             . $areaHint;
    }

    /**
     * Mendeteksi nama kecamatan aktif meskipun salah ketik atau dipisah spasi
     * (misal: "kedung banteng" -> "kedungbanteng", "suradaddi" -> "Suradadi").
     */
    private function detectMatchedArea(string $normalizedMessage, array $activeAreas): ?string
    {
        $words = array_values(array_filter(preg_split('/\s+/', $normalizedMessage)));
        $candidates = $words;

        // Gabungkan 2 kata bersebelahan tanpa spasi (bigram) untuk menangani nama wilayah 2 kata
        $wordCount = count($words);
        for ($i = 0; $i < $wordCount - 1; $i++) {
            $candidates[] = $words[$i] . $words[$i + 1];
        }

        foreach ($activeAreas as $area) {
            $cleanArea = Str::lower(preg_replace('/\s+/', '', $area));

            foreach ($candidates as $candidate) {
                if ($this->isFuzzyMatch($candidate, $cleanArea)) {
                    return $area;
                }
            }
        }

        return null;
    }

    /**
     * Mengubah singkatan chat & bahasa sehari-hari menjadi kata baku.
     */
    private function normalizeText(string $text): string
    {
        $text = Str::lower(preg_replace('/[^\w\s]/u', ' ', $text));

        $slangMap = [
            'brp'      => 'berapa',
            'hrg'      => 'harga',
            'hrga'     => 'harga',
            'ga'       => 'tidak',
            'gak'      => 'tidak',
            'nggak'    => 'tidak',
            'tdk'      => 'tidak',
            'yg'       => 'yang',
            'utk'      => 'untuk',
            'dgn'      => 'dengan',
            'sy'       => 'saya',
            'aku'      => 'saya',
            'km'       => 'kamu',
            'servis'   => 'perbaikan',
            'service'  => 'perbaikan',
            'benerin'  => 'perbaikan',
            'rusak'    => 'perbaikan',
            'bersihin' => 'cuci',
            'pasangin' => 'pasang',
            'daerah'   => 'area',
            'wilayah'  => 'area',
            'kec'      => 'kecamatan',
        ];

        $words = preg_split('/\s+/', trim($text));
        $normalized = array_map(fn ($w) => $slangMap[$w] ?? $w, $words);

        return implode(' ', $normalized);
    }

    /**
     * Mengecek kemiripan kata menggunakan jarak Levenshtein (toleransi typo 1-2 huruf).
     */
    private function isFuzzyMatch(string $inputWord, string $targetWord): bool
    {
        $inputWord = Str::limit(Str::ascii($inputWord), 100, '');
        $targetWord = Str::limit(Str::ascii($targetWord), 100, '');

        if ($inputWord === $targetWord) {
            return true;
        }

        $lenInput = strlen($inputWord);
        $lenTarget = strlen($targetWord);

        // Hindari salah cocok pada kata terlalu pendek (misal: "air" vs "ada")
        if ($lenInput < 4 || $lenTarget < 4 || abs($lenInput - $lenTarget) > 2) {
            return false;
        }

        $maxDistance = $lenTarget >= 6 ? 2 : 1;

        return levenshtein($inputWord, $targetWord) <= $maxDistance;
    }

    /**
     * Pencocokan Knowledge Base yang toleran terhadap typo dan singkatan.
     */
    private function searchKnowledgeBase(string $normalizedMsg): Collection
    {
        $userTokens = collect(preg_split('/\s+/', $normalizedMsg))
            ->filter(fn ($word) => strlen($word) >= 3)
            ->unique()
            ->values();

        if ($userTokens->isEmpty()) {
            return collect();
        }

        return ChatbotKnowledge::where('is_active', true)
            ->get()
            ->map(function ($item) use ($userTokens, $normalizedMsg) {
                $score = 0;

                $keywords = collect(explode(',', Str::lower((string) $item->keywords)))
                    ->map(fn ($k) => trim($k))
                    ->filter();

                // 1. Cek kecocokan terhadap daftar keywords
                foreach ($keywords as $kw) {
                    if ($kw === '') {
                        continue;
                    }

                    // Cocok persis sebagai frasa
                    if (Str::contains($normalizedMsg, $kw)) {
                        $score += 3;
                        continue;
                    }

                    // Cocok per kata dengan toleransi typo (Levenshtein)
                    $kwWords = preg_split('/\s+/', $kw);
                    foreach ($kwWords as $kwWord) {
                        foreach ($userTokens as $uToken) {
                            if ($this->isFuzzyMatch($uToken, $kwWord)) {
                                $score += 2;
                                break 2;
                            }
                        }
                    }
                }

                // 2. Cek kecocokan terhadap judul & pertanyaan
                $targetTokens = collect(preg_split('/\s+/', $this->normalizeText($item->title . ' ' . $item->question)))
                    ->filter(fn ($w) => strlen($w) >= 3)
                    ->unique();

                foreach ($userTokens as $uToken) {
                    foreach ($targetTokens as $tToken) {
                        if ($this->isFuzzyMatch($uToken, $tToken)) {
                            $score += 1;
                            break;
                        }
                    }
                }

                $item->match_score = $score;
                return $item;
            })
            ->filter(fn ($item) => $item->match_score >= 2)
            ->sortByDesc('match_score')
            ->take(3);
    }

    /**
     * Request ke Gemini API dengan fallback aman jika gagal/timeout.
     */
    private function callGemini(string $systemPrompt, string $userMessage): string
    {
        $apiKey = config('services.gemini.key');
        $model = config('services.gemini.model', 'gemini-2.5-flash');

        if (empty($apiKey)) {
            return 'Maaf, asisten AI sedang dalam pemeliharaan. Silakan hubungi admin melalui tombol WhatsApp di pojok kanan bawah.';
        }

        try {
            $response = Http::timeout(15)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                [
                    'systemInstruction' => [
                        'parts' => [['text' => $systemPrompt]],
                    ],
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [['text' => $userMessage]],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.2,
                        'maxOutputTokens' => 450,
                    ],
                ]
            );

            if ($response->successful()) {
                $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
                if (!empty($text)) {
                    return trim($text);
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return 'Maaf, Asisten ACKU sedang mengalami gangguan koneksi. Kamu bisa langsung klik tombol WhatsApp di pojok kanan bawah untuk dibantu admin.';
    }
}