<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Models\Technician;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 6 pesanan CONTOH (is_sample = true) untuk menguji daftar, filter, dan alur admin.
 * Aman dijalankan ulang: pesanan dengan kode yang sama dilewati.
 */
class BookingSeeder extends Seeder
{
    private array $flow = [
        BookingStatus::Diterima,
        BookingStatus::Dikonfirmasi,
        BookingStatus::TeknisiMenuju,
        BookingStatus::SelesaiLunas,
    ];

    public function run(): void
    {
        $service = fn (string $slug) => Service::where('slug', $slug)->firstOrFail();
        $area = fn (string $name) => ServiceArea::where('name', $name)->firstOrFail();
        $tech = fn (string $name) => Technician::where('name', $name)->firstOrFail();

        $rows = [
            [
                'code' => 'ACKU-7K3PQ9', 'name' => 'Rina Pratama', 'phone' => '6281200000001',
                'service' => 'cuci-ac', 'qty' => 1, 'ac' => 'Split', 'pk' => 1.0,
                'day' => 1, 'time' => '11.00', 'area' => 'Warureja', 'address' => 'Jl. Raya Warureja No. 12, Warureja, Kab. Tegal',
                'complaint' => 'AC kurang dingin. Mohon dibersihkan.', 'tech' => null,
                'status' => BookingStatus::Diterima,
            ],
            [
                'code' => 'ACKU-4M8XD2', 'name' => 'Dewi Lestari', 'phone' => '6281200000002',
                'service' => 'perbaikan-ac', 'qty' => 1, 'ac' => 'Split', 'pk' => 1.5,
                'day' => 1, 'time' => '13.00', 'area' => 'Suradadi', 'address' => 'Jl. Raya Suradadi No. 5, Suradadi, Kab. Tegal',
                'complaint' => 'AC bocor air.', 'tech' => 'Budi Santoso',
                'status' => BookingStatus::Dikonfirmasi,
            ],
            [
                'code' => 'ACKU-9T2HW6', 'name' => 'Agus Setiawan', 'phone' => '6281200000003',
                'service' => 'pasang-ac', 'qty' => 2, 'ac' => 'Split', 'pk' => 1.0,
                'day' => 0, 'time' => '09.00', 'area' => 'Warureja', 'address' => 'Jl. Melati No. 8, Warureja, Kab. Tegal',
                'complaint' => null, 'tech' => 'Andi Pratama',
                'status' => BookingStatus::TeknisiMenuju,
            ],
            [
                'code' => 'ACKU-3R7VB5', 'name' => 'Maya Putri', 'phone' => '6281200000004',
                'service' => 'cuci-ac', 'qty' => 2, 'ac' => 'Cassette', 'pk' => 2.0,
                'day' => 2, 'time' => '15.00', 'area' => 'Suradadi', 'address' => 'Jl. Anggrek No. 20, Suradadi, Kab. Tegal',
                'complaint' => 'AC berisik saat menyala.', 'tech' => null,
                'status' => BookingStatus::Dikonfirmasi,
            ],
            [
                'code' => 'ACKU-8N4CJ7', 'name' => 'Hendra Wijaya', 'phone' => '6281200000005',
                'service' => 'maintenance-ac', 'qty' => 1, 'ac' => 'Standing', 'pk' => 2.0,
                'day' => 3, 'time' => '17.00', 'area' => 'Warureja', 'address' => 'Jl. Dahlia No. 3, Warureja, Kab. Tegal',
                'complaint' => 'Perawatan rutin.', 'tech' => null,
                'status' => BookingStatus::Diterima,
            ],
            [
                'code' => 'ACKU-6P5LZ3', 'name' => 'Citra Anggraini', 'phone' => '6281200000006',
                'service' => 'cuci-ac', 'qty' => 1, 'ac' => 'Split', 'pk' => 1.0,
                'day' => -2, 'time' => '11.00', 'area' => 'Suradadi', 'address' => 'Jl. Cempaka No. 7, Suradadi, Kab. Tegal',
                'complaint' => null, 'tech' => 'Budi Santoso',
                'status' => BookingStatus::SelesaiLunas,
            ],
        ];

        foreach ($rows as $r) {
            if (Booking::where('code', $r['code'])->exists()) {
                continue;
            }

            DB::transaction(function () use ($r, $service, $area, $tech) {
                $svc = $service($r['service']);
                $technician = $r['tech'] ? $tech($r['tech']) : null;
                $createdAt = now()->subDays(3);
                $unitPrice = $svc->base_price;

                $booking = new Booking();
                $booking->forceFill([
                    'code' => $r['code'],
                    'customer_name' => $r['name'],
                    'customer_phone' => $r['phone'],
                    'service_id' => $svc->id,
                    'quantity' => $r['qty'],
                    'ac_type' => $r['ac'],
                    'ac_capacity' => $r['pk'],
                    'visit_date' => now()->addDays($r['day'])->toDateString(),
                    'visit_time' => $r['time'],
                    'service_area_id' => $area($r['area'])->id,
                    'address' => $r['address'],
                    'complaint' => $r['complaint'],
                    'unit_price' => $unitPrice,
                    'estimated_price' => $unitPrice !== null ? $unitPrice * $r['qty'] : null,
                    'technician_id' => $technician?->id,
                    'status' => $r['status'],
                    'payment_status' => PaymentStatus::BelumLunas,
                    'is_sample' => true,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ])->save();

                // Riwayat status: dari null -> Diterima, dst. sampai status sekarang.
                $targetIndex = array_search($r['status'], $this->flow, true);
                $previous = null;
                foreach (array_slice($this->flow, 0, $targetIndex + 1) as $i => $step) {
                    BookingStatusHistory::create([
                        'booking_id' => $booking->id,
                        'from_status' => $previous,
                        'to_status' => $step,
                        'user_id' => null,
                        'actor_label' => $i === 0 ? 'Pelanggan' : 'Admin (data contoh)',
                        'note' => null,
                        'created_at' => $createdAt->copy()->addHours($i * 3),
                    ]);
                    $previous = $step;
                }

                if ($r['status'] === BookingStatus::SelesaiLunas) {
                    $this->completeAndPay($booking, $technician);
                }
            });
        }
    }

    /** Contoh pesanan lunas: jasa 100.000 + freon 75.000 - diskon 25.000 = 150.000. */
    private function completeAndPay(Booking $booking, ?Technician $technician): void
    {
        $paidAt = now()->subDays(2)->setTime(14, 30);

        $booking->costItems()->create(['name' => 'Tambahan freon', 'amount' => 75000]);

        $booking->forceFill([
            'final_service_price' => 100000,
            'final_discount' => 25000,
            'final_total' => 150000,
            'completion_notes' => 'Data contoh: pembersihan selesai, freon ditambah.',
            'completed_at' => $paidAt->copy()->subHours(3),
            'paid_at' => $paidAt,
            'payment_status' => PaymentStatus::Lunas,
        ])->save();

        $receipt = Receipt::create([
            'booking_id' => $booking->id,
            'receipt_number' => 'RCP-' . $paidAt->format('Ymd') . '-0001',
            'access_token' => Str::random(40),
            'paid_at' => $paidAt,
            'customer_name' => $booking->customer_name,
            'customer_phone' => $booking->customer_phone,
            'address' => $booking->address,
            'technician_name' => $technician?->name,
            'service_name' => 'Cuci AC',
            'quantity' => $booking->quantity,
            'ac_type' => $booking->ac_type,
            'ac_capacity' => $booking->ac_capacity,
            'service_total' => 100000,
            'extra_total' => 75000,
            'discount_total' => 25000,
            'grand_total' => 150000,
            'payment_method' => 'Tunai (COD)',
            'warranty_days' => (int) config('acku.warranty.days'),
            'warranty_terms' => config('acku.warranty.terms'),
            'issued_by' => null,
        ]);

        $items = [
            ['service', 'Cuci AC (' . $booking->quantity . ' unit)', 100000],
            ['extra', 'Tambahan freon', 75000],
            ['discount', 'Diskon promo', 25000],
        ];
        foreach ($items as $i => [$type, $label, $amount]) {
            ReceiptItem::create([
                'receipt_id' => $receipt->id,
                'type' => $type,
                'label' => $label,
                'amount' => $amount,
                'sort_order' => $i,
            ]);
        }
    }
}