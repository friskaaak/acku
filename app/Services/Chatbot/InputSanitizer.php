<?php

namespace App\Services\Chatbot;

/**
 * Mengganti data pribadi di pesan pelanggan SEBELUM dikirim ke Gemini.
 * Hanya mengganti teks di memori. Tidak menyentuh database, jadi tidak membuat lambat.
 */
class InputSanitizer
{
    public function mask(string $text): string
    {
        // Kode pesanan, contoh ACKU-7K3PQ9 (toleran huruf kecil, spasi, atau strip)
        $text = preg_replace('/\backu[\s\-_]?[a-z0-9]{6}\b/i', '[KODE]', $text) ?? $text;

        // Alamat email
        $text = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[EMAIL]', $text) ?? $text;

        // Nomor telepon Indonesia: 08..., +62..., 62...
        $text = preg_replace('/(?<!\w)(?:\+?62|0)[\d\s().\-]{7,16}\d/', '[NOMOR]', $text) ?? $text;

        // Deretan angka panjang lain (bisa nomor identitas atau rekening)
        $text = preg_replace('/\b\d{8,}\b/', '[ANGKA]', $text) ?? $text;

        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }
}