<?php

namespace App\Support;

class Pricing
{
    /**
     * Hitung harga satuan berdasarkan layanan, jenis AC, dan kapasitas PK.
     * Dibulatkan ke kelipatan Rp5.000 agar nominal rapi.
     */
    public static function unitPrice(?int $basePrice, ?string $acType, ?string $acCapacity): ?int
    {
        if ($basePrice === null) {
            return null;
        }

        $typeMult = (float) (config('acku.ac_type_multipliers')[$acType] ?? 1.0);
        $capMult = (float) (config('acku.ac_capacity_multipliers')[(string) $acCapacity] ?? 1.0);

        $raw = $basePrice * $typeMult * $capMult;

        return (int) (round($raw / 5000) * 5000);
    }

    public static function estimate(?int $basePrice, ?string $acType, ?string $acCapacity, int $quantity): ?int
    {
        $unit = self::unitPrice($basePrice, $acType, $acCapacity);

        return $unit !== null ? $unit * max(1, $quantity) : null;
    }
}