<?php

namespace App\Services\Chatbot;

use App\Models\ChatbotKnowledgeItem;

/**
 * Pencarian pengetahuan dengan penilaian kata kunci (bukan embeddings atau semantic search).
 * Hanya item aktif yang dicari, dan hasilnya langsung mengikuti perubahan admin.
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

        // 1. Kata kunci (frasa): paling berbobot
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

            if ($this->containsSequence($qTokens, $kt)) {
                $skor += min(12, 5 * count($kt));
            }
        }

        // 2. Judul
        $judul = array_unique($this->tokens($item->title));
        $skor += 3 * count(array_intersect($judul, $qUnik));

        // 3. Pertanyaan
        $pertanyaanTokens = $this->tokens((string) $item->question);
        $skor += 2 * count(array_intersect(array_unique($pertanyaanTokens), $qUnik));

        // 4. Isi jawaban (maksimal +4)
        $jawaban = array_unique($this->tokens($item->answer));
        $skor += min(4, count(array_intersect($jawaban, $qUnik)));

        // 5. Pertanyaan persis sama
        if ($pertanyaanTokens !== [] && implode(' ', $pertanyaanTokens) === $qNorm) {
            $skor += 15;
        }

        return $skor;
    }

    /** Memecah teks jadi kata baku: huruf kecil, tanpa tanda baca, tanpa kata umum, sinonim disatukan. */
    public function tokens(string $text): array
    {
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9\s]/', ' ', $text) ?? '';

        $stop = array_flip((array) config('chatbot.stopwords', []));
        $sinonim = (array) config('chatbot.synonyms', []);
        $hasil = [];

        foreach (preg_split('/\s+/', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $kata) {
            if (strlen($kata) > 5 && str_ends_with($kata, 'nya')) {
                $kata = substr($kata, 0, -3); // harganya -> harga
            }

            $kata = $sinonim[$kata] ?? $kata;

            if (strlen($kata) < 2 || isset($stop[$kata])) {
                continue;
            }

            $hasil[] = $kata;
        }

        return $hasil;
    }

    private function containsSequence(array $haystack, array $needle): bool
    {
        $n = count($needle);
        $h = count($haystack);

        for ($i = 0; $i + $n <= $h; $i++) {
            if (array_slice($haystack, $i, $n) === $needle) {
                return true;
            }
        }

        return false;
    }
}