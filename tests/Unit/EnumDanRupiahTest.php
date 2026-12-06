<?php

namespace Tests\Unit;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Support\Rupiah;
use App\Support\WhatsApp;
use PHPUnit\Framework\TestCase;

class EnumDanRupiahTest extends TestCase
{
    public function test_format_rupiah(): void
    {
        $this->assertSame('Rp.0,-', Rupiah::format(0));
        $this->assertSame('Rp.75.000,-', Rupiah::format(75000));
        $this->assertSame('Rp.1.250.000,-', Rupiah::format(1250000));
    }

    public function test_normalisasi_nomor_whatsapp(): void
    {
        $this->assertSame('6281234567890', WhatsApp::normalize('0812-3456-7890'));
        $this->assertSame('6281234567890', WhatsApp::normalize('+62 812 3456 7890'));
        $this->assertNull(WhatsApp::normalize('123'));
    }

    public function test_booking_dan_payment_status_enum(): void
    {
        $this->assertSame(1, BookingStatus::Diterima->step());
        $this->assertSame(4, BookingStatus::SedangDikerjakan->step());
        $this->assertSame(5, BookingStatus::SelesaiLunas->step());
        $this->assertSame(0, BookingStatus::Dibatalkan->step());
        $this->assertCount(6, BookingStatus::options());
        $this->assertSame('Sedang Dikerjakan', BookingStatus::options()['sedang_dikerjakan']);
        $this->assertSame('Selesai & Lunas', BookingStatus::options()['selesai_lunas']);
        $this->assertSame('Dibatalkan', BookingStatus::options()['dibatalkan']);
        $this->assertSame('Lunas', PaymentStatus::Lunas->label());
    }
}