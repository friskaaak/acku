<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Diterima = 'diterima';
    case Dikonfirmasi = 'dikonfirmasi';
    case TeknisiMenuju = 'teknisi_menuju_lokasi';
    case SelesaiLunas = 'selesai_lunas';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Diterima => 'Diterima',
            self::Dikonfirmasi => 'Dikonfirmasi',
            self::TeknisiMenuju => 'Teknisi Menuju Lokasi',
            self::SelesaiLunas => 'Selesai & Lunas',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** Nama tahap di stepper halaman Cek Pesanan. */
    public function stepLabel(): string
    {
        return match ($this) {
            self::Diterima => 'Pesanan Diterima',
            self::Dikonfirmasi => 'Dikonfirmasi',
            self::TeknisiMenuju => 'Teknisi Menuju Lokasi',
            self::SelesaiLunas => 'Selesai & Lunas',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** Urutan tahap (1 sampai 4; 0 jika dibatalkan). */
    public function step(): int
    {
        return match ($this) {
            self::Diterima => 1,
            self::Dikonfirmasi => 2,
            self::TeknisiMenuju => 3,
            self::SelesaiLunas => 4,
            self::Dibatalkan => 0,
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Diterima => 'text-bg-secondary',
            self::Dikonfirmasi => 'text-bg-info',
            self::TeknisiMenuju => 'text-bg-warning',
            self::SelesaiLunas => 'text-bg-success',
            self::Dibatalkan => 'text-bg-danger',
        };
    }

    /** Daftar 4 tahap aktif untuk stepper pelanggan. */
    public static function progressCases(): array
    {
        return [
            self::Diterima,
            self::Dikonfirmasi,
            self::TeknisiMenuju,
            self::SelesaiLunas,
        ];
    }

    /** Pasangan value => label untuk dropdown dan filter. */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}