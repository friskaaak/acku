<?php

namespace App\Support;

/**
 * Helper tautan WhatsApp (wa.me). Hanya MEMBUAT tautan.
 * Membuka tautan bukan berarti pesan terkirim.
 */
class WhatsApp
{
    /** Ubah 0812..., +62812..., 62812... jadi 62812... atau null jika tidak valid. */
    public static function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return preg_match('/^628\d{8,11}$/', $digits) ? $digits : null;
    }

    public static function ackuNumber(): ?string
    {
        return self::normalize(config('acku.whatsapp.number'));
    }

    /** Tanpa $number berarti chat ke ACKU. */
    public static function link(string $message = '', ?string $number = null): string
    {
        $target = $number !== null ? self::normalize($number) : self::ackuNumber();

        if ($target === null) {
            return '#';
        }

        $url = 'https://wa.me/' . $target;

        return $message !== '' ? $url . '?text=' . rawurlencode($message) : $url;
    }

    /** Tautan "bagikan": WhatsApp membuka pesan siap kirim, penerima dipilih pengguna sendiri. */
    public static function shareLink(string $message): string
    {
        return 'https://wa.me/?text=' . rawurlencode($message);
    }
}