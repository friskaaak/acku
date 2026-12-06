<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Support\WhatsApp;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Support\Pricing;

class BookingService
{
    public function __construct(private SlotService $slots)
    {
    }

    /** Simpan pesanan baru beserta riwayat statusnya dalam satu transaksi. */
    public function create(array $data): Booking
    {
        return DB::transaction(function () use ($data) {
            $service = Service::where('id', $data['service_id'])->where('is_active', true)->firstOrFail();
            $area = ServiceArea::where('id', $data['service_area_id'])->where('is_active', true)->firstOrFail();
            $phone = WhatsApp::normalize($data['customer_phone']);
            $quantity = (int) $data['quantity'];

            // Pengiriman ganda: pesanan identik dalam 5 menit terakhir dianggap pesanan yang sama.
            $duplicate = Booking::where('customer_phone', $phone)
                ->where('service_id', $service->id)
                ->where('visit_date', $data['visit_date'])
                ->where('visit_time', $data['visit_time'])
                ->where('created_at', '>=', now()->subMinutes(5))
                ->first();

            if ($duplicate) {
                return $duplicate;
            }

            // Validasi ulang slot di server (dengan lock) supaya tidak terjadi overbooking.
            $date = Carbon::createFromFormat('Y-m-d', $data['visit_date'], config('app.timezone'))->startOfDay();
            if (! $this->slots->isAvailable($date, $data['visit_time'], true)) {
                throw ValidationException::withMessages([
                    'visit_time' => 'Jam ' . $data['visit_time'] . ' sudah penuh atau tidak tersedia. Pilih jam lain, ya.',
                ]);
            }

            // Harga dihitung server, bukan dari browser.
            // Harga satuan dihitung server berdasarkan layanan, jenis AC, dan kapasitas PK.
            $unitPrice = Pricing::unitPrice(
                $service->base_price,
                $data['ac_type'],
                $data['ac_capacity']
            );

            $booking = new Booking();
            $booking->fill([
                'customer_name' => trim($data['customer_name']),
                'customer_phone' => $phone,
                'service_id' => $service->id,
                'quantity' => $quantity,
                'ac_type' => $data['ac_type'],
                'ac_capacity' => $data['ac_capacity'],
                'visit_date' => $data['visit_date'],
                'visit_time' => $data['visit_time'],
                'service_area_id' => $area->id,
                'address' => trim($data['address']),
                'complaint' => filled($data['complaint'] ?? null) ? trim($data['complaint']) : null,
                'unit_price' => $unitPrice,
                'estimated_price' => $unitPrice !== null ? $unitPrice * $quantity : null,
            ]);
            $booking->forceFill([
                'status' => BookingStatus::Diterima,
                'payment_status' => PaymentStatus::BelumLunas,
            ])->save();

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'from_status' => null,
                'to_status' => BookingStatus::Diterima,
                'user_id' => null,
                'actor_label' => 'Pelanggan',
                'note' => 'Pesanan dibuat lewat form.',
            ]);

            return $booking;
        });
    }
}