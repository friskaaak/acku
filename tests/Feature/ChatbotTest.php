<?php

namespace Tests\Feature;

use Tests\Concerns\ChatbotTestHelpers;
use Tests\Concerns\SafeRefreshDatabase;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use SafeRefreshDatabase;
    use ChatbotTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpChatbotTest();
    }

    public function test_sapaan_dijawab_lokal_tanpa_memanggil_api_gemini(): void
    {
        $this->kirim('Halo')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('source', 'local');
    }

    public function test_pertanyaan_dijawab_gemini_dan_menyimpan_riwayat_sesi(): void
    {
        $this->isiLayanan();
        $this->isiPengetahuan();
        $this->fakeGemini('Cuci AC mulai dari Rp.100.000,- per unit.');

        $this->kirim('Berapa harga cuci AC?')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('source', 'ai')
            ->assertJsonPath('message', 'Cuci AC mulai dari Rp.100.000,- per unit.');

        $this->assertCount(2, session('chatbot_history', []));

        // Percakapan baru mereset riwayat lama
        $this->kirim('Halo lagi', true)->assertOk();
        $this->assertCount(2, session('chatbot_history', []));
    }

    public function test_fallback_ke_knowledge_base_saat_gemini_error(): void
    {
        $this->isiPengetahuan();
        $this->fakeGeminiError(503, 'Service unavailable');

        $this->kirim('Berapa harga cuci AC?')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('source', 'kb');
    }

    public function test_validasi_menolak_pesan_kosong_atau_terlalu_panjang(): void
    {
        $this->kirim('')->assertStatus(422);
        $this->kirim(str_repeat('a', 305))->assertStatus(422);
    }

    public function test_perintah_cli_chatbot_tanya_berjalan_normal(): void
    {
        $this->isiLayanan();
        $this->isiPengetahuan();
        $this->fakeGemini('Jawaban uji CLI berhasil.');

        $this->artisan('chatbot:tanya', ['pesan' => 'Berapa harga cuci AC?'])
            ->assertSuccessful();
    }
}