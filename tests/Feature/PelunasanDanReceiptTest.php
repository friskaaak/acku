<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Receipt;
use Tests\Concerns\BuildsAckuData;
use Tests\Concerns\SafeRefreshDatabase;
use Tests\TestCase;

class PelunasanDanReceiptTest extends TestCase
{
    use SafeRefreshDatabase;
    use BuildsAckuData;

    public function test_admin_dapat_melunasi_pesanan_dan_menerbitkan_receipt(): void
    {
        $admin = $this->admin();
        $booking = $this->readyBooking();

        $this->actingAs($admin)
            ->post(route('admin.bookings.settle', $booking), $this->settlePayload([
                'service_price' => 100000,
                'extras' => [['name' => 'Tambah Freon', 'amount' => 50000]],
                'discount' => 10000,
            ]))
            ->assertRedirect(route('admin.bookings.receipt', $booking));

        $booking->refresh();
        $receipt = $booking->receipt;

        $this->assertNotNull($receipt);
        $this->assertSame(BookingStatus::SelesaiLunas, $booking->status);
        $this->assertSame(PaymentStatus::Lunas, $booking->payment_status);
        $this->assertSame(100000, $receipt->service_total);
        $this->assertSame(50000, $receipt->extra_total);
        $this->assertSame(10000, $receipt->discount_total);
        $this->assertSame(140000, $receipt->grand_total);

        // Pelunasan ulang ditolak tanpa membuat receipt ganda
        $this->actingAs($admin)
            ->post(route('admin.bookings.settle', $booking), $this->settlePayload())
            ->assertRedirect(route('admin.bookings.show', $booking));

        $this->assertSame(1, Receipt::count());
    }

    public function test_halaman_receipt_dan_unduh_pdf_berfungsi_dengan_token_valid(): void
    {
        $receipt = $this->paidReceipt();

        $this->get(route('receipts.show', $receipt->access_token))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee($receipt->receipt_number);

        $this->get(route('receipts.pdf', $receipt->access_token))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_token_receipt_tidak_valid_mengembalikan_404(): void
    {
        $this->get('/receipt/token-tidak-valid-123')->assertNotFound();
        $this->get('/receipt/' . str_repeat('a', 40))->assertNotFound();
    }
}