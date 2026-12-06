<?php

namespace App\Console\Commands;

use App\Services\Chatbot\ChatbotService;
use Illuminate\Console\Command;

class ChatbotTanya extends Command
{
    protected $signature = 'chatbot:tanya {pesan : Pertanyaan yang ingin diuji} {--tanpa-ai : Lewati Gemini untuk menguji jalur cadangan}';

    protected $description = 'Menguji chatbot dari terminal (tanpa browser). API key tidak pernah ditampilkan.';

    public function handle(ChatbotService $chatbot): int
    {
        $pesan = trim((string) $this->argument('pesan'));

        if ($pesan === '') {
            $this->error('Tulis pertanyaannya. Contoh: php artisan chatbot:tanya "Berapa harga cuci AC?"');

            return self::FAILURE;
        }

        $pakaiAi = ! $this->option('tanpa-ai');

        $this->newLine();
        $this->line('Model          : ' . (config('chatbot.gemini.model') ?: '(kosong)'));
        $this->line('API key        : ' . (filled(config('chatbot.gemini.api_key')) ? 'terisi' : 'BELUM diisi'));
        $this->line('Mode           : ' . ($pakaiAi ? 'dengan Gemini' : 'tanpa Gemini (uji jalur cadangan)'));
        $this->newLine();

        $hasil = $chatbot->answer($pesan, [], $pakaiAi);
        $meta = $hasil['meta'];

        $this->line('Pertanyaan     : ' . $pesan);
        $this->line('Dikirim ke AI  : ' . $meta['clean']);
        $this->newLine();

        $this->line('Pengetahuan yang cocok:');
        if ($meta['kb'] === []) {
            $this->line('  (tidak ada)');
        }
        foreach ($meta['kb'] as $i => $k) {
            $this->line(sprintf('  %d. [skor %d] %s (%s)', $i + 1, $k['score'], $k['title'], $k['category']));
        }
        $this->newLine();

        $this->line('Sumber jawaban : ' . $hasil['source'] . '   (ai = Gemini, kb = knowledge base, local = skrip sapaan, fallback = tidak ada info)');
        $this->line('Gemini         : ' . ($meta['gemini'] ?? '-') . (isset($meta['gemini_hint']) ? '  -> ' . $meta['gemini_hint'] : ''));
        $this->line('Butuh admin    : ' . ($hasil['needs_admin'] ? 'ya' : 'tidak'));
        $this->line('Waktu          : ' . ($meta['elapsed_ms'] ?? 0) . ' ms');
        $this->newLine();

        $this->line('Jawaban:');
        $this->line($hasil['message']);
        $this->newLine();

        $this->line('Tombol:');
        if ($hasil['actions'] === []) {
            $this->line('  (tidak ada)');
        }
        foreach ($hasil['actions'] as $a) {
            $this->line('  - ' . $a['label'] . ' -> ' . $a['url']);
        }
        $this->newLine();

        return self::SUCCESS;
    }
}