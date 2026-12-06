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
        $this->assertSame('Rp.100.000,-', Rupiah::format(100000));
        $this->assertSame('Rp.0,-', Rupiah::format(0));
        $this->assertSame('Mulai dari Rp.150.000,-', Rupiah::startingFrom(150000));
        $this->assertSame('Harga menyesuaikan', Rupiah::startingFrom(null));
    }

    public function test_normalisasi_nomor_whatsapp(): void
    {
        $this->assertSame('6281234567890', WhatsApp::normalize('0812-3456-7890'));
        $this->assertSame('6281234567890', WhatsApp::normalize('+62 812 3456 7890'));
        $this->assertSame('6281234567890', WhatsApp::normalize('81234567890'));
        $this->assertNull(WhatsApp::normalize('12345'));
        $this->assertNull(WhatsApp::normalize(null));
    }

    public function test_booking_dan_payment_status_enum(): void
    {
        $this->assertSame(1, BookingStatus::Diterima->step());
        $this->assertSame(4, BookingStatus::SelesaiLunas->step());
        $this->assertCount(4, BookingStatus::options());
        $this->assertSame('Selesai & Lunas', BookingStatus::options()['selesai_lunas']);
        $this->assertSame('Lunas', PaymentStatus::Lunas->label());
    }
}