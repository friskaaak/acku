<?php

namespace Tests\Feature;

use Tests\Concerns\BuildsAckuData;
use Tests\Concerns\SafeRefreshDatabase;
use Tests\TestCase;

class CekPesananTest extends TestCase
{
    use SafeRefreshDatabase;
    use BuildsAckuData;

    public function test_pelanggan_dapat_melihat_status_pesanan_dengan_kode_dan_nomor_wa(): void
    {
        $booking = $this->makeBooking([
            'customer_name' => 'Rina Pelanggan',
            'customer_phone' => '6281234567890',
        ]);

        $kodeTanpaStrip = strtolower(str_replace('-', ' ', $booking->code));

        $this->post(route('tracking.check'), [
            'code' => $kodeTanpaStrip,
            'phone' => '0812-3456-7890',
        ])->assertRedirect(route('tracking.result'));

        $this->get(route('tracking.result'))
            ->assertOk()
            ->assertSee($booking->code)
            ->assertSee('Pesanan Diterima')
            ->assertSee('Jl. Merdeka No. 10, Bandung');
    }

    public function test_kombinasi_kode_dan_nomor_salah_ditolak_dan_dibatasi_rate_limit(): void
    {
        $booking = $this->makeBooking(['customer_phone' => '6281234567890']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('tracking.check'), [
                'code' => $booking->code,
                'phone' => '089999999999',
            ])->assertSessionHasErrors('lookup');
        }

        $this->post(route('tracking.check'), [
            'code' => $booking->code,
            'phone' => '081234567890',
        ])->assertSessionHasErrors('lookup');
    }

    public function test_reset_menghapus_sesi_pelacakan(): void
    {
        $booking = $this->makeBooking(['customer_phone' => '6281234567890']);

        $this->post(route('tracking.check'), [
            'code' => $booking->code,
            'phone' => '081234567890',
        ])->assertRedirect(route('tracking.result'));

        $this->post(route('tracking.reset'))
            ->assertRedirect(route('tracking.form'));

        $this->get(route('tracking.result'))
            ->assertRedirect(route('tracking.form'));
    }
}