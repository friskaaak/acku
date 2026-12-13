<?php

namespace App\Services\Chatbot;

use App\Support\WhatsApp;
use Illuminate\Support\Facades\Cache;

class ChatbotService
{
    public function __construct(
        private InputSanitizer $sanitizer,
        private KnowledgeSearchService $search,
        private OperationalFacts $facts,
        private ChatbotPromptBuilder $prompts,
        private GeminiClient $gemini,
        private ChatActionResolver $actions,
    ) {
    }

    public function answer(string $pesan, array $history = [], bool $useAi = true): array
    {
        $mulai = microtime(true);
        $bersih = $this->sanitizer->mask($pesan);
        $meta = ['clean' => $bersih, 'kb' => [], 'knowledge_ids' => [], 'gemini' => null];

        $selesai = function (string $teks, string $sumber, array $aksi = [], bool $butuhAdmin = false) use (&$meta, $mulai): array {
            $meta['elapsed_ms'] = (int) round((microtime(true) - $mulai) * 1000);

            return [
                'success' => true,
                'message' => $teks,
                'actions' => $aksi,
                'needs_admin' => $butuhAdmin,
                'source' => $sumber,
                'meta' => $meta,
            ];
        };

        if ($bersih === '' || preg_match('/^(\[(KODE|NOMOR|EMAIL|ANGKA)\]\s*)+$/', $bersih)) {
            return $selesai(
                'Demi keamanan datamu, aku tidak memproses nomor atau kode di chat ini. Untuk cek status pesanan, pakai halaman Cek Pesanan, ya. Ada hal lain yang mau ditanyakan?',
                'local',
                $this->actions->build(['cek'])
            );
        }

        $sapaan = $this->smallTalk($bersih);
        if ($sapaan !== null) {
            return $selesai($sapaan, 'local');
        }

        $hits = $this->search->search($bersih);
        $meta['kb'] = array_map(fn ($h) => [
            'id' => $h['item']->id ?? null,
            'title' => $h['item']->title,
            'category' => $h['item']->category,
            'score' => $h['score'],
        ], $hits);
        $meta['knowledge_ids'] = array_values(array_filter(array_map(fn ($h) => $h['item']->id ?? null, $hits)));

        // Smart Cache berbasis token baku (tahan variasi singkatan & urutan kata)
        $tokens = $this->search->tokens($bersih);
        sort($tokens);
        $cacheKey = $tokens !== []
            ? 'chatbot_sem_' . md5(implode('_', $tokens))
            : 'chatbot_raw_' . md5(strtolower(trim($bersih)));

        if ($history === [] && Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            $meta['gemini'] = 'cache_hit';

            return $selesai($cached['teks'], 'cache', $cached['aksi'], $cached['butuhAdmin']);
        }

        if ($useAi) {
            // Plafon harian 350 panggilan AI untuk mengamankan kuota gratis
            $kuotaKey = 'gemini_daily_' . now()->format('Y-m-d');
            $terpakai = (int) Cache::get($kuotaKey, 0);

            if ($terpakai >= 350) {
                $meta['gemini'] = 'kuota_harian_habis';
                return $this->fallback($bersih, $hits, $selesai);
            }

            Cache::put($kuotaKey, $terpakai + 1, now()->endOfDay());

            try {
                // Batasi riwayat maksimal 3 giliran terakhir agar eksekusi cepat (< 10 detik Vercel)
                $ringkasHistory = array_slice($history, -6);

                $teks = $this->gemini->generate(
                    $this->prompts->system($this->facts->forPrompt(), $hits),
                    $this->prompts->contents($ringkasHistory, $bersih)
                );

                [$teks, $butuhAdmin] = $this->postProcess($teks);

                if ($teks === '') {
                    throw new GeminiUnavailableException('empty');
                }

                $meta['gemini'] = 'ok';
                $aksiResolved = $this->actions->resolve($bersih, $hits, $butuhAdmin);

                if ($history === [] && ! $butuhAdmin) {
                    Cache::put($cacheKey, [
                        'teks' => $teks,
                        'aksi' => $aksiResolved,
                        'butuhAdmin' => $butuhAdmin,
                    ], 3600);
                }

                return $selesai($teks, 'ai', $aksiResolved, $butuhAdmin);
            } catch (GeminiUnavailableException $e) {
                $meta['gemini'] = $e->reason;
                $meta['gemini_hint'] = $e->hint();
            }
        } else {
            $meta['gemini'] = 'dilewati';
        }

        return $this->fallback($bersih, $hits, $selesai);
    }

    private function fallback(string $bersih, array $hits, callable $selesai): array
    {
        if ($hits !== []) {
            $atas = $hits[0]['item'];
            $teks = trim($atas->answer);
            $tambahan = $this->facts->extraFor($atas->category);

            if ($tambahan !== null) {
                $teks .= "\n\n" . $tambahan;
            }

            return $selesai($teks, 'kb', $this->actions->resolve($bersih, $hits, false), false);
        }

        $teks = WhatsApp::ackuNumber() !== null
            ? 'Maaf, informasi tersebut belum tersedia di asisten ACKU. Kamu bisa menghubungi admin ACKU melalui WhatsApp untuk mendapatkan informasi lebih lanjut.'
            : 'Maaf, informasi tersebut belum tersedia di asisten ACKU. Kamu bisa melihat halaman Kontak untuk menghubungi admin ACKU.';

        return $selesai($teks, 'fallback', $this->actions->resolve($bersih, [], true), true);
    }

    private function postProcess(string $teks): array
    {
        $butuhAdmin = (bool) preg_match('/\[\[\s*ADMIN\s*\]\]/i', $teks);

        $teks = preg_replace('/\s*\[\[\s*ADMIN\s*\]\]\s*/i', ' ', $teks) ?? $teks;
        $teks = preg_replace('/\*\*(.+?)\*\*/s', '$1', $teks) ?? $teks;
        $teks = preg_replace('/^\s{0,3}#{1,6}\s*/m', '', $teks) ?? $teks;
        $teks = preg_replace('/^\s*[\*•]\s+/m', '- ', $teks) ?? $teks;
        $teks = preg_replace('#https?://\S+#i', '', $teks) ?? $teks;
        $teks = preg_replace("/[ \t]+\n/", "\n", $teks) ?? $teks;
        $teks = preg_replace("/\n{3,}/", "\n\n", $teks) ?? $teks;
        $teks = trim($teks);

        $maks = (int) config('chatbot.answer_max_chars', 1200);

        if (mb_strlen($teks) > $maks) {
            $potong = mb_substr($teks, 0, $maks);
            $akhir = max(mb_strrpos($potong, '.'), mb_strrpos($potong, '!'), mb_strrpos($potong, '?'));
            $teks = ($akhir !== false && $akhir > $maks * 0.5) ? mb_substr($potong, 0, $akhir + 1) : rtrim($potong) . '...';
        }

        return [$teks, $butuhAdmin];
    }

    private function smallTalk(string $bersih): ?string
    {
        $n = trim((string) preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9\s]/', ' ', strtolower($bersih))));
        $n = preg_replace('/([a-z])\1{2,}/', '$1', $n) ?? $n;
        $sopan = '(?: (?:kak|min|admin|acku|ya|dong|nih|banyak|atas bantuannya))*';

        if (preg_match('/^(?:halo|hai|hi|hello|hallo|permisi|pagi|siang|sore|malam|selamat (?:pagi|siang|sore|malam)|assalamualaikum|assalamu alaikum)' . $sopan . '$/', $n)) {
            return 'Halo! Aku Asisten ACKU. Mau tanya soal layanan, harga, jadwal, atau cara pesan teknisi?';
        }

        if (preg_match('/^(?:terima kasih|terimakasih|makasih|makasi|mksh|mksi|thanks|thank you|trims|thx|tq)' . $sopan . '$/', $n)) {
            return 'Sama-sama! Kalau ada yang mau ditanyakan lagi, tanya aja ya.';
        }

        if (preg_match('/^(?:sampai jumpa|dadah|dada|bye|daa)' . $sopan . '$/', $n)) {
            return 'Sampai jumpa! Semoga AC kamu segera adem lagi.';
        }

        return null;
    }
}