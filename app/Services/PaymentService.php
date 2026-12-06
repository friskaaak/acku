<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BookingAlreadyPaid;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * Pelunasan tunai (COD) yang sudah dikonfirmasi admin.
     * Semua angka dihitung ulang di sini; nilai dari browser tidak dipercaya.
     */
    public function settle(Booking $booking, array $data, User $admin): Receipt
    {
        // Ulangi jika nomor receipt kebetulan bentrok dengan pelunasan lain di detik yang sama.
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(fn () => $this->doSettle($booking->id, $data, $admin));
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 3) {
                    throw $e;
                }
            }
        }
    }

    private function doSettle(int $bookingId, array $data, User $admin): Receipt
    {
        // Kunci baris pesanan: permintaan kedua harus menunggu, lalu melihat pesanan sudah lunas.
        $booking = Booking::with(['service', 'technician'])
            ->whereKey($bookingId)
            ->lockForUpdate()
            ->firstOrFail();

        if ($booking->isPaid() || $booking->status === BookingStatus::SelesaiLunas || $booking->receipt()->exists()) {
            throw new BookingAlreadyPaid();
        }
        if ($booking->status === BookingStatus::Dibatalkan) {
            throw ValidationException::withMessages([
                'settle' => 'Pesanan yang sudah dibatalkan tidak bisa dilunasi.',
            ]);
        }
        if ($booking->status !== BookingStatus::SedangDikerjakan) {
            throw ValidationException::withMessages([
                'settle' => 'Pelunasan hanya bisa dilakukan saat status pesanan Sedang Dikerjakan.',
            ]);
        }
        if (! $booking->technician) {
            throw ValidationException::withMessages([
                'settle' => 'Tugaskan teknisi dulu sebelum pelunasan.',
            ]);
        }

        // ---------- Hitung ulang di server ----------
        $servicePrice = (int) $data['service_price'];

        $extras = collect($data['extras'] ?? [])
            ->filter(fn ($row) => is_array($row) && filled($row['name'] ?? null) && filled($row['amount'] ?? null))
            ->map(fn ($row) => ['name' => trim($row['name']), 'amount' => (int) $row['amount']])
            ->values();

        $extraTotal = (int) $extras->sum('amount');
        $subtotal = $servicePrice + $extraTotal;
        $discountPercent = isset($data['discount_percent']) ? (float) $data['discount_percent'] : 0.0;

        if ($discountPercent > 0) {
            $discount = (int) round($subtotal * ($discountPercent / 100));
        } else {
            $discount = (int) ($data['discount'] ?? 0);
        }

        $grandTotal = $subtotal - $discount;

        if ($servicePrice < 0 || $discountPercent < 0 || $discountPercent > 100 || $discount < 0 || $grandTotal < 0) {
            throw ValidationException::withMessages([
                'discount_percent' => 'Diskon tidak boleh lebih dari 100% total biaya.',
            ]);
        }

        $now = now();
        $oldStatus = $booking->status;

        // ---------- Simpan rincian biaya sebagai data transaksi ----------
        foreach ($extras as $extra) {
            $booking->costItems()->create($extra);
        }

        $booking->forceFill([
            'final_service_price' => $servicePrice,
            'final_discount' => $discount,
            'final_total' => $grandTotal,
            'completion_notes' => filled($data['completion_notes'] ?? null) ? trim($data['completion_notes']) : null,
            'before_photo_path' => $data['before_photo_path'] ?? $booking->before_photo_path,
            'after_photo_path' => $data['after_photo_path'] ?? $booking->after_photo_path,
            'completed_at' => $now,
            'paid_at' => $now,
            'payment_status' => PaymentStatus::Lunas,
            'status' => BookingStatus::SelesaiLunas,
        ])->save();

        // ---------- Receipt (snapshot) ----------
        $receipt = Receipt::create([
            'booking_id' => $booking->id,
            'receipt_number' => $this->nextReceiptNumber($now),
            'access_token' => Str::random(40),
            'paid_at' => $now,
            'customer_name' => $booking->customer_name,
            'customer_phone' => $booking->customer_phone,
            'address' => $booking->address,
            'technician_name' => $booking->technician->name,
            'service_name' => $booking->service->name,
            'quantity' => $booking->quantity,
            'ac_type' => $booking->ac_type,
            'ac_capacity' => $booking->ac_capacity,
            'service_total' => $servicePrice,
            'extra_total' => $extraTotal,
            'discount_total' => $discount,
            'grand_total' => $grandTotal,
            'payment_method' => 'Tunai (COD)',
            'warranty_days' => (int) config('acku.warranty.days'),
            'warranty_terms' => config('acku.warranty.terms'),
            'issued_by' => $admin->id,
        ]);

        $lines = [['service', $booking->service->name . ' (' . $booking->quantity . ' unit)', $servicePrice]];
        foreach ($extras as $extra) {
            $lines[] = ['extra', $extra['name'], $extra['amount']];
        }
        if ($discount > 0) {
            $pctLabel = rtrim(rtrim(number_format($discountPercent, 2, ',', ''), '0'), ',');
            $lines[] = ['discount', $discountPercent > 0 ? "Diskon ({$pctLabel}%)" : 'Diskon', $discount];
        }

        foreach ($lines as $i => [$type, $label, $amount]) {
            ReceiptItem::create([
                'receipt_id' => $receipt->id,
                'type' => $type,
                'label' => $label,
                'amount' => $amount,
                'sort_order' => $i,
            ]);
        }

        // ---------- Riwayat / jejak audit admin ----------
        BookingStatusHistory::create([
            'booking_id' => $booking->id,
            'from_status' => $oldStatus,
            'to_status' => BookingStatus::SelesaiLunas,
            'user_id' => $admin->id,
            'actor_label' => 'Admin: ' . ($admin->username ?: $admin->name),
            'note' => 'Teknisi ' . $booking->technician->name . ' mengonfirmasi pembayaran tunai dari pelanggan; pelunasan disahkan admin. Receipt ' . $receipt->receipt_number . '.',
            'created_at' => now(),
        ]);

        return $receipt;
    }

    /** Contoh: RCP-20261018-0001 (urutan per hari). Kolom receipt_number bersifat unik. */
    private function nextReceiptNumber(\Carbon\CarbonInterface $now): string
    {
        $prefix = 'RCP-' . $now->format('Ymd') . '-';
        $next = Receipt::where('receipt_number', 'like', $prefix . '%')->count() + 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}