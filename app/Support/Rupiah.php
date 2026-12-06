<?php

namespace App\Support;

class Rupiah
{
    /** Format mengikuti desain Figma: Rp.100.000,- */
    public static function format(int|float|null $amount): string
    {
        return 'Rp.' . number_format((float) $amount, 0, ',', '.') . ',-';
    }

    /** "Mulai dari Rp.100.000,-" atau "Harga menyesuaikan" jika tidak ada harga dasar. */
    public static function startingFrom(?int $basePrice): string
    {
        return $basePrice === null
            ? 'Harga menyesuaikan'
            : 'Mulai dari ' . self::format($basePrice);
    }
}