<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use Tests\Concerns\BuildsAckuData;
use Tests\Concerns\SafeRefreshDatabase;
use Tests\TestCase;

class PemesananTest extends TestCase
{
    use SafeRefreshDatabase;
    use BuildsAckuData;

    public function test_pelanggan_dapat_membuat_pesanan_baru(): void
    {
        $this->makeTechnician();
        $service = $this->makeService(['base_price' => 120000]);
        $area = $this->makeArea();
        $token = 'token-pelanggan-1';

        $payload = $this->bookingPayload([
            'submission_token' => $token,
            'service_id' => $service->id,
            'service_area_id' => $area->id,
            'quantity' => 2,
            'customer_phone' => '0812-3456-7890',
        ]);

        $response = $this->withBookingToken($token)->post(route('bookings.store'), $payload);

        $booking = Booking::firstOrFail();
        $response->assertRedirect(route('bookings.success'));

        $this->assertSame('6281234567890', $booking->customer_phone);
        $this->assertSame(240000, $booking->estimated_price);
        $this->assertSame(BookingStatus::Diterima, $booking->status);
        $this->assertSame(PaymentStatus::BelumLunas, $booking->payment_status);

        $this->get(route('bookings.success'))
            ->assertOk()
            ->assertSee($booking->code);
    }

    public function test_pengiriman_ganda_dengan_token_sama_tidak_membuat_pesanan_baru(): void
    {
        $this->makeTechnician();
        $token = 'token-unik-999';
        $payload = $this->bookingPayload(['submission_token' => $token]);

        $this->withBookingToken($token)->post(route('bookings.store'), $payload)->assertRedirect();
        $this->post(route('bookings.store'), $payload)->assertRedirect();

        $this->assertSame(1, Booking::count());
    }

    public function test_validasi_menolak_tanggal_lewat_dan_nomor_tidak_valid(): void
    {
        $payload = $this->bookingPayload([
            'visit_date' => now()->subDay()->toDateString(),
            'customer_phone' => '123',
        ]);

        $this->post(route('bookings.store'), $payload)
            ->assertSessionHasErrors(['visit_date', 'customer_phone']);

        $this->assertSame(0, Booking::count());
    }
}