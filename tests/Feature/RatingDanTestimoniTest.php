<?php

namespace Tests\Feature;

use App\Models\Review;
use Tests\Concerns\BuildsAckuData;
use Tests\Concerns\SafeRefreshDatabase;
use Tests\TestCase;

class RatingDanTestimoniTest extends TestCase
{
    use SafeRefreshDatabase;
    use BuildsAckuData;

    public function test_pelanggan_yang_pesanan_selesai_lunas_dapat_memberi_rating_dan_tampil_di_beranda(): void
    {
        $receipt = $this->paidReceipt([
            'customer_name' => 'Dimas Pratama',
            'customer_phone' => '6281234567890',
        ]);
        $booking = $receipt->booking;

        // Masuk lewat Cek Pesanan
        $this->post(route('tracking.check'), [
            'code' => $booking->code,
            'phone' => '081234567890',
        ])->assertRedirect(route('tracking.result'));

        $this->get(route('tracking.result'))
            ->assertOk()
            ->assertSee('Beri Rating');

        // Kirim rating dan ulasan
        $this->post(route('tracking.review'), [
            'rating' => 5,
            'comment' => 'Teknisi datang tepat waktu dan hasil cuci AC sangat bersih.',
        ])->assertRedirect(route('tracking.result'));

        $this->assertDatabaseHas('reviews', [
            'booking_id' => $booking->id,
            'customer_name' => 'Dimas Pratama',
            'rating' => 5,
        ]);

        // Tidak bisa mengirim ulasan ganda untuk pesanan yang sama
        $this->post(route('tracking.review'), [
            'rating' => 4,
            'comment' => 'Ulasan kedua tidak boleh masuk.',
        ])->assertRedirect(route('tracking.result'));

        $this->assertSame(1, Review::count());

        // Ulasan tampil di halaman utama (Kata Pelanggan)
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Kata Pelanggan')
            ->assertSee('Dimas Pratama')
            ->assertSee('Teknisi datang tepat waktu dan hasil cuci AC sangat bersih.')
            ->assertDontSee('Contoh ulasan:');
    }

    public function test_pesanan_yang_belum_selesai_tidak_bisa_diberi_rating(): void
    {
        $booking = $this->makeBooking([
            'customer_phone' => '6281234567890',
        ]);

        $this->post(route('tracking.check'), [
            'code' => $booking->code,
            'phone' => '081234567890',
        ])->assertRedirect(route('tracking.result'));

        $this->post(route('tracking.review'), [
            'rating' => 5,
            'comment' => 'Belum selesai sudah coba kasih bintang.',
        ])->assertRedirect(route('tracking.result'));

        $this->assertSame(0, Review::count());
    }
}