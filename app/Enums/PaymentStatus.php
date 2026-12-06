<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case BelumLunas = 'belum_lunas';
    case Lunas = 'lunas';

    public function label(): string
    {
        return match ($this) {
            self::BelumLunas => 'Belum Lunas',
            self::Lunas => 'Lunas',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::BelumLunas => 'text-bg-secondary',
            self::Lunas => 'text-bg-success',
        };
    }
}