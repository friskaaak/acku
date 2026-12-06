<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Review;
use App\Services\SlotService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsAckuData;
use Tests\Concerns\SafeRefreshDatabase;
use Tests\TestCase;

class OperasionalAdminLengkapTest extends TestCase
{
    use SafeRefreshDatabase;
    use BuildsAckuData;

    public function test_teknisi_terkunci_di_hari_yang_sama_sampai_lunas_namun_bisa_dipakai_di_hari_berbeda(): void
    {
        $admin = $this->admin();
        $teknisi = $this->makeTechnician(['name' => 'Pak Budi']);
        $hariIni = now()->toDateString();
        $besok = now()->addDay()->toDateString();

        $bookingHariIni1 = $this->makeBooking(['visit_date' => $hariIni, 'visit_time' => '09.00']);
        $bookingHariIni2 = $this->makeBooking(['visit_date' => $hariIni, 'visit_time' => '13.00']);
        $bookingBesok = $this->makeBooking(['visit_date' => $besok, 'visit_time' => '09.00']);

        // Tugaskan teknisi ke pesanan 1 hari ini (belum lunas)
        $this->actingAs($admin)
            ->patch(route('admin.bookings.update', $bookingHariIni1), [
                'status' => BookingStatus::Dikonfirmasi->value,
                'technician_id' => $teknisi->id,
            ])
            ->assertRedirect(route('admin.bookings.show', $bookingHariIni1));

        // Di hari yang sama, teknisi tidak bisa dipakai ke pesanan 2 sebelum pesanan 1 lunas
        $this->actingAs($admin)
            ->patch(route('admin.bookings.update', $bookingHariIni2), [
                'status' => BookingStatus::Dikonfirmasi->value,
                'technician_id' => $teknisi->id,
            ])
            ->assertSessionHasErrors('technician_id');

        // Di hari berbeda (besok), teknisi tetap bisa ditugaskan
        $this->actingAs($admin)
            ->patch(route('admin.bookings.update', $bookingBesok), [
                'status' => BookingStatus::Dikonfirmasi->value,
                'technician_id' => $teknisi->id,
            ])
            ->assertRedirect(route('admin.bookings.show', $bookingBesok));

        // Ubah status pesanan 1 menjadi Sedang Dikerjakan, lalu lunasi
        $this->actingAs($admin)
            ->patch(route('admin.bookings.update', $bookingHariIni1), [
                'status' => BookingStatus::SedangDikerjakan->value,
                'technician_id' => $teknisi->id,
            ])
            ->assertRedirect(route('admin.bookings.show', $bookingHariIni1));

        $this->actingAs($admin)
            ->post(route('admin.bookings.settle', $bookingHariIni1), $this->settlePayload())
            ->assertRedirect(route('admin.bookings.receipt', $bookingHariIni1));

        // Setelah pesanan 1 lunas, teknisi bebas dipakai ke pesanan 2 di hari yang sama
        $this->actingAs($admin)
            ->patch(route('admin.bookings.update', $bookingHariIni2), [
                'status' => BookingStatus::Dikonfirmasi->value,
                'technician_id' => $teknisi->id,
            ])
            ->assertRedirect(route('admin.bookings.show', $bookingHariIni2));
    }

    public function test_pembatalan_pesanan_mengembalikan_kuota_slot_jam(): void
    {
        $admin = $this->admin();
        $this->makeTechnician(['is_active' => true]);
        $besok = now()->addDay();
        $tanggal = $besok->toDateString();

        $booking = $this->makeBooking(['visit_date' => $tanggal, 'visit_time' => '09.00']);
        $this->assertFalse(app(SlotService::class)->isAvailable($besok, '09.00'));

        $this->actingAs($admin)
            ->patch(route('admin.bookings.update', $booking), [
                'status' => BookingStatus::Dibatalkan->value,
            ])
            ->assertRedirect(route('admin.bookings.show', $booking));

        $this->assertTrue(app(SlotService::class)->isAvailable($besok, '09.00'));
    }

    public function test_pelunasan_dengan_foto_dokumentasi_dan_log_pengingat_whatsapp(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $booking = $this->readyBooking();

        $this->actingAs($admin)
            ->postJson(route('admin.bookings.whatsapp.log', $booking), ['type' => 'pengingat_pelanggan'])
            ->assertOk();

        $this->actingAs($admin)
            ->postJson(route('admin.bookings.whatsapp.log', $booking), ['type' => 'info_teknisi'])
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.bookings.settle', $booking), $this->settlePayload([
                'before_photo' => UploadedFile::fake()->image('sebelum.jpg'),
                'after_photo' => UploadedFile::fake()->image('sesudah.jpg'),
            ]))
            ->assertRedirect(route('admin.bookings.receipt', $booking));

        $booking->refresh();
        $this->assertNotNull($booking->before_photo_path);
        $this->assertNotNull($booking->after_photo_path);
        Storage::disk('public')->assertExists($booking->before_photo_path);
        Storage::disk('public')->assertExists($booking->after_photo_path);
    }

    public function test_admin_dapat_memoderasi_ulasan_dan_mengelola_master_data(): void
    {
        $admin = $this->admin();
        $receipt = $this->paidReceipt();

        $review = Review::create([
            'booking_id' => $receipt->booking_id,
            'service_id' => $receipt->booking->service_id,
            'customer_name' => 'Raka',
            'rating' => 5,
            'comment' => 'Pelayanan cepat dan rapi.',
            'is_visible' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.reviews.toggle', $review))
            ->assertRedirect();

        $this->assertFalse($review->fresh()->is_visible);

        $this->actingAs($admin)
            ->post(route('admin.master.areas.store'), ['name' => 'Tegal Selatan'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.master.technicians.store'), [
                'name' => 'Mas Agung',
                'phone' => '081299998888',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('service_areas', ['name' => 'Tegal Selatan']);
        $this->assertDatabaseHas('technicians', ['name' => 'Mas Agung', 'phone' => '6281299998888']);
    }
}