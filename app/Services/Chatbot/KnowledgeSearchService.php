<?php

namespace App\Services\Chatbot;

use App\Models\ChatbotKnowledgeItem;

/**
 * Pencarian pengetahuan dengan penilaian kata kunci yang toleran terhadap
 * singkatan chat, huruf berulang, dan salah ketik (typo).
 */
class KnowledgeSearchService
{
    /** @return array<int, array{item: ChatbotKnowledgeItem, score: int}> */
    public function search(string $query, ?int $limit = null): array
    {
        $limit ??= (int) config('chatbot.knowledge_top', 3);
        $min = (int) config('chatbot.min_score', 4);

        $qTokens = $this->tokens($query);
        if ($qTokens === []) {
            return [];
        }

        $qNorm = implode(' ', $qTokens);
        $hasil = [];

        foreach (ChatbotKnowledgeItem::active()->get() as $item) {
            $skor = $this->score($item, $qTokens, $qNorm);

            if ($skor >= $min) {
                $hasil[] = ['item' => $item, 'score' => $skor];
            }
        }

        usort($hasil, fn ($a, $b) => ($b['score'] <=> $a['score']) ?: ($a['item']->id <=> $b['item']->id));

        return array_slice($hasil, 0, $limit);
    }

    private function score(ChatbotKnowledgeItem $item, array $qTokens, string $qNorm): int
    {
        $skor = 0;
        $qUnik = array_unique($qTokens);

        // 1. Kata kunci (frasa): paling berbobot (mendukung typo per kata)
        $sudah = [];
        foreach ($item->keywordList() as $kata) {
            $kt = $this->tokens($kata);
            if ($kt === []) {
                continue;
            }
            $tanda = implode(' ', $kt);
            if (isset($sudah[$tanda])) {
                continue; // sinonim yang sama tidak dihitung dua kali
            }
            $sudah[$tanda] = true;

            if ($this->containsFuzzySequence($qTokens, $kt)) {
                $skor += min(12, 5 * count($kt));
            }
        }

        // 2. Judul (mendukung typo)
        $judul = array_unique($this->tokens($item->title));
        $skor += 3 * $this->countFuzzyOverlap($judul, $qUnik);

        // 3. Pertanyaan (mendukung typo)
        $pertanyaanTokens = $this->tokens((string) $item->question);
        $skor += 2 * $this->countFuzzyOverlap(array_unique($pertanyaanTokens), $qUnik);

        // 4. Isi jawaban (maksimal +4, mendukung typo)
        $jawaban = array_unique($this->tokens($item->answer));
        $skor += min(4, $this->countFuzzyOverlap($jawaban, $qUnik));

        // 5. Pertanyaan persis sama
        if ($pertanyaanTokens !== [] && implode(' ', $pertanyaanTokens) === $qNorm) {
            $skor += 15;
        }

        return $skor;
    }

    /**
     * Memecah teks jadi kata baku: huruf kecil, ringkas huruf berulang,
     * normalisasi singkatan chat + sinonim config, dan hapus stopwords.
     */
    public function tokens(string $text): array
    {
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9\s]/', ' ', $text) ?? '';

        $stop = array_flip((array) config('chatbot.stopwords', []));
        $sinonim = (array) config('chatbot.synonyms', []);
        $slangBawaan = [
            'brp'      => 'berapa',
            'hrg'      => 'harga',
            'hrga'     => 'harga',
            'ga'       => 'tidak',
            'gak'      => 'tidak',
            'nggak'    => 'tidak',
            'gk'       => 'tidak',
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
            'garnsi'   => 'garansi',
            'bcor'     => 'bocor',
            'dngin'    => 'dingin',
        ];

        $hasil = [];

        foreach (preg_split('/\s+/', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $kata) {
            // Ringkas huruf berulang >= 3 kali: "bocooor" -> "bocor", "dingiiin" -> "dingin"
            $kata = preg_replace('/([a-z])\1{2,}/', '$1', $kata) ?? $kata;

            if (strlen($kata) > 5 && str_ends_with($kata, 'nya')) {
                $kata = substr($kata, 0, -3); // harganya -> harga, garnsinya -> garnsi
            }

            // Prioritaskan sinonim dari config/chatbot.php, lalu kamus singkatan bawaan
            $kata = $sinonim[$kata] ?? $slangBawaan[$kata] ?? $kata;

            if (strlen($kata) < 2 || isset($stop[$kata])) {
                continue;
            }

            $hasil[] = $kata;
        }

        return $hasil;
    }

    /**
     * Mengecek apakah urutan kata $needle muncul di $haystack dengan toleransi typo.
     */
    private function containsFuzzySequence(array $haystack, array $needle): bool
    {
        $n = count($needle);
        $h = count($haystack);

        for ($i = 0; $i + $n <= $h; $i++) {
            $cocokSemua = true;

            for ($j = 0; $j < $n; $j++) {
                if (! $this->isTokenMatch($haystack[$i + $j], $needle[$j])) {
                    $cocokSemua = false;
                    break;
                }
            }

            if ($cocokSemua) {
                return true;
            }
        }

        return false;
    }

    /**
     * Menghitung jumlah kata unik pada target yang cocok (persis maupun fuzzy) dengan token query.
     */
    private function countFuzzyOverlap(array $targetUniqueTokens, array $queryUniqueTokens): int
    {
        $jumlahCocok = 0;

        foreach ($targetUniqueTokens as $target) {
            foreach ($queryUniqueTokens as $queryToken) {
                if ($this->isTokenMatch($queryToken, $target)) {
                    $jumlahCocok++;
                    break;
                }
            }
        }

        return $jumlahCocok;
    }

    /**
     * Mencocokkan dua token: persis sama, atau mirip dengan jarak Levenshtein
     * (toleransi 1 huruf untuk kata 4-5 karakter, 2 huruf untuk >= 6 karakter).
     */
    private function isTokenMatch(string $inputWord, string $targetWord): bool
    {
        if ($inputWord === $targetWord) {
            return true;
        }

        $lenInput = strlen($inputWord);
        $lenTarget = strlen($targetWord);

        // Abaikan kata terlalu pendek (< 4) agar tidak salah cocok (misal: "air" vs "ada")
        // dan batasi maksimal 100 karakter demi keamanan fungsi levenshtein() PHP
        if ($lenInput < 4 || $lenTarget < 4 || $lenInput > 100 || $lenTarget > 100) {
            return false;
        }

        if (abs($lenInput - $lenTarget) > 2) {
            return false;
        }

        $maxDistance = $lenTarget >= 6 ? 2 : 1;

        return levenshtein($inputWord, $targetWord) <= $maxDistance;
    }
}