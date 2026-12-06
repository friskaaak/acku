<?php

namespace Tests\Concerns;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Receipt;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Models\Technician;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Support\Str;

trait BuildsAckuData
{
    protected ?User $cachedAdmin = null;

    protected function makeService(array $override = []): Service
    {
        $n = Service::count() + 1;

        return Service::create(array_merge([
            'slug' => 'layanan-uji-' . $n . '-' . Str::lower(Str::random(4)),
            'name' => 'Cuci AC Uji ' . $n,
            'description' => 'Deskripsi layanan uji coba.',
            'base_price' => 100000,
            'sort_order' => $n,
            'is_active' => true,
        ], $override));
    }

    protected function makeArea(array $override = []): ServiceArea
    {
        $n = ServiceArea::count() + 1;

        return ServiceArea::create(array_merge([
            'name' => 'Area Uji ' . $n . ' ' . Str::random(3),
            'is_active' => true,
            'is_sample' => false,
        ], $override));
    }

    protected function makeTechnician(array $override = []): Technician
    {
        $n = Technician::count() + 1;

        return Technician::create(array_merge([
            'name' => 'Teknisi Uji ' . $n,
            'phone' => '62812345678' . str_pad((string) $n, 2, '0', STR_PAD_LEFT),
            'show_phone' => false,
            'is_active' => true,
            'is_sample' => false,
        ], $override));
    }

    protected function makeAdmin(array $override = []): User
    {
        $n = User::count() + 1;

        return User::create(array_merge([
            'name' => 'Admin Uji ' . $n,
            'username' => 'adminuji' . $n,
            'email' => "adminuji{$n}@acku.local",
            'password' => 'password123',
        ], $override));
    }

    protected function admin(): User
    {
        return $this->cachedAdmin ??= $this->makeAdmin(['username' => 'admin']);
    }

    protected function tomorrowDate(): string
    {
        return now()->addDay()->toDateString();
    }

    protected function makeBooking(array $override = [], array $force = []): Booking
    {
        $service = isset($override['service_id'])
            ? Service::findOrFail($override['service_id'])
            : $this->makeService();
        $area = isset($override['service_area_id'])
            ? ServiceArea::findOrFail($override['service_area_id'])
            : $this->makeArea();

        $qty = $override['quantity'] ?? 1;
        $unit = array_key_exists('unit_price', $override) ? $override['unit_price'] : $service->base_price;

        $booking = Booking::create(array_merge([
            'customer_name' => 'Budi Pelanggan',
            'customer_phone' => '6281234567890',
            'service_id' => $service->id,
            'quantity' => $qty,
            'ac_type' => 'Split',
            'ac_capacity' => '1',
            'visit_date' => $this->tomorrowDate(),
            'visit_time' => '09.00',
            'service_area_id' => $area->id,
            'address' => 'Jl. Merdeka No. 10, Bandung',
            'complaint' => 'AC kurang dingin',
            'unit_price' => $unit,
            'estimated_price' => $unit !== null ? $unit * $qty : null,
        ], $override));

        if ($force !== []) {
            $booking->forceFill($force)->save();
        }

        return $booking->fresh();
    }

    protected function readyBooking(array $override = [], array $force = []): Booking
    {
        $tech = $force['technician_id'] ?? $this->makeTechnician()->id;

        return $this->makeBooking($override, array_merge([
            'status' => BookingStatus::SedangDikerjakan,
            'payment_status' => PaymentStatus::BelumLunas,
            'technician_id' => $tech,
        ], $force));
    }

    protected function settle(Booking $booking, array $data = [], ?User $admin = null): Receipt
    {
        $payload = array_merge([
            'service_price' => $booking->estimated_price ?? 100000,
            'extras' => [],
            'discount' => 0,
            'completion_notes' => 'Selesai dikerjakan dengan baik.',
        ], $data);

        return app(PaymentService::class)->settle($booking, $payload, $admin ?? $this->admin());
    }

    protected function paidReceipt(array $bookingOverride = [], array $settleData = []): Receipt
    {
        $booking = $this->readyBooking($bookingOverride);

        return $this->settle($booking, $settleData);
    }

    protected function bookingPayload(array $override = []): array
    {
        $service = isset($override['service_id'])
            ? Service::findOrFail($override['service_id'])
            : $this->makeService();
        $area = isset($override['service_area_id'])
            ? ServiceArea::findOrFail($override['service_area_id'])
            : $this->makeArea();

        return array_merge([
            'submission_token' => 'token-uji-' . Str::random(10),
            'customer_name' => 'Siti Pelanggan',
            'customer_phone' => '081234567891',
            'service_id' => $service->id,
            'quantity' => 1,
            'ac_type' => 'Split',
            'ac_capacity' => '1',
            'visit_date' => $this->tomorrowDate(),
            'visit_time' => '11.00',
            'service_area_id' => $area->id,
            'address' => 'Jl. Asia Afrika No. 25',
            'complaint' => 'Minta dibersihkan rutin',
        ], $override);
    }

    protected function settlePayload(array $override = []): array
    {
        return array_merge([
            'service_price' => 100000,
            'extras' => [
                ['name' => 'Isi Freon', 'amount' => 50000],
            ],
            'discount_percent' => 10,
            'completion_notes' => 'Pekerjaan selesai dan normal.',
            'price_confirmed' => '1',
            'cash_confirmed' => '1',
        ], $override);
    }

    protected function withBookingToken(string $token = 'token-uji-123'): self
    {
        return $this->withSession(['booking_tokens' => [$token => now()->timestamp]]);
    }
}