<?php

namespace Tests\Concerns;

use App\Models\ChatbotKnowledgeItem;
use Database\Seeders\ChatbotKnowledgeSeeder;
use Database\Seeders\ServiceAreaSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

trait ChatbotTestHelpers
{
    protected function setUpChatbotTest(): void
    {
        Http::preventStrayRequests();
    }

    protected function fakeGemini(string $replyText = 'Halo! Layanan cuci AC mulai dari Rp.100.000,- per unit.'): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => $replyText]],
                    ],
                ]],
            ], 200),
        ]);
    }

    protected function fakeGeminiError(int $status = 500, string $message = 'Internal error'): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => $message],
            ], $status),
        ]);
    }

    protected function isiLayanan(): void
    {
        $this->seed(ServiceSeeder::class);
        $this->seed(ServiceAreaSeeder::class);
    }

    protected function isiPengetahuan(): void
    {
        $this->seed(ChatbotKnowledgeSeeder::class);
    }

    protected function kirim(string $message, bool $newConversation = false): TestResponse
    {
        return $this->postJson(route('chatbot.message'), [
            'message' => $message,
            'new_conversation' => $newConversation,
        ]);
    }

    protected function makeKnowledge(array $override = []): ChatbotKnowledgeItem
    {
        return ChatbotKnowledgeItem::create(array_merge([
            'category' => 'umum',
            'title' => 'Info Uji Chatbot',
            'question' => 'Bagaimana cara kerja ACKU?',
            'answer' => 'Pelanggan cukup mengisi form pemesanan online tanpa login.',
            'keywords' => 'cara kerja, pesan online',
            'is_active' => true,
        ], $override));
    }
}