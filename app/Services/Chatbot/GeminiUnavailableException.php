<?php

namespace App\Services\Chatbot;

use RuntimeException;

/** Dilempar saat Gemini tidak bisa dipakai. $reason adalah kode alasan, bukan pesan untuk pelanggan. */
class GeminiUnavailableException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct('Gemini tidak tersedia: ' . $reason);
    }

    /** Penjelasan untuk pengembang (dipakai perintah chatbot:tanya), bukan untuk pelanggan. */
    public function hint(): string
    {
        return match ($this->reason) {
            'no_key' => 'GEMINI_API_KEY belum diisi di .env (atau belum php artisan optimize:clear).',
            'no_model' => 'GEMINI_MODEL kosong di .env.',
            'cooldown' => 'Gemini sedang diistirahatkan sekitar 60 detik setelah kena batas kuota (429). Coba lagi sebentar.',
            'local_limit' => 'Batas panggilan per menit di aplikasi tercapai (GEMINI_MAX_CALLS_PER_MINUTE). Coba lagi sebentar.',
            'rate_limited' => 'Kuota Gemini habis atau terlalu cepat (HTTP 429). Bisa juga model ini tidak punya kuota free tier di akunmu: coba ganti GEMINI_MODEL.',
            'auth' => 'API key ditolak (HTTP 401/403). Periksa key di Google AI Studio.',
            'bad_request' => 'Permintaan ditolak (HTTP 400). Biasanya API key tidak valid atau nama model salah. Lihat storage/logs/laravel.log.',
            'model_not_found' => 'Model tidak ditemukan (HTTP 404). Periksa GEMINI_MODEL.',
            'server_error' => 'Server Gemini bermasalah (HTTP 5xx). Coba lagi nanti.',
            'timeout' => 'Gemini terlalu lama menjawab (melewati GEMINI_TIMEOUT).',
            'network' => 'Tidak bisa terhubung ke Gemini. Periksa koneksi internet.',
            'blocked' => 'Jawaban diblokir filter keamanan Gemini.',
            'empty_max_tokens' => 'Token jawaban habis sebelum ada teks. Naikkan GEMINI_MAX_OUTPUT_TOKENS.',
            'empty', 'invalid' => 'Respons Gemini kosong atau formatnya tidak dikenali.',
            default => 'Penyebab lain. Lihat storage/logs/laravel.log.',
        };
    }
}