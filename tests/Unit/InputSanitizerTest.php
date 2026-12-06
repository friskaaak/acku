<?php

namespace Tests\Unit;

use App\Services\Chatbot\InputSanitizer;
use PHPUnit\Framework\TestCase;

class InputSanitizerTest extends TestCase
{
    public function test_menyaring_data_pribadi_dari_pesan(): void
    {
        $sanitizer = new InputSanitizer();

        $hasil = $sanitizer->mask('Cek pesanan ACKU-7K3PQ9 nomor 081234567890 email budi@example.com');

        $this->assertStringContainsString('[KODE]', $hasil);
        $this->assertStringContainsString('[NOMOR]', $hasil);
        $this->assertStringContainsString('[EMAIL]', $hasil);
        $this->assertStringNotContainsString('ACKU-7K3PQ9', $hasil);
        $this->assertStringNotContainsString('081234567890', $hasil);
        $this->assertStringNotContainsString('budi@example.com', $hasil);
    }

    public function test_menyaring_angka_panjang_dan_spasi_ganda(): void
    {
        $sanitizer = new InputSanitizer();

        $hasil = $sanitizer->mask('  NIK   3273010101900001   nomor  +62 812-3456-7890  ');

        $this->assertSame('NIK [ANGKA] nomor [NOMOR]', $hasil);
    }
}