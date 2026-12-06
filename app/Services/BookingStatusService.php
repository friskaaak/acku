<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingStatusService
{
    /**
     * Ubah teknisi dan/atau status operasional. Mengembalikan true jika ada yang berubah.
     * Pelunasan TIDAK lewat sini.
     */
    public function update(Booking $booking, array $data, User $admin): bool
    {
        return DB::transaction(function () use ($booking, $data, $admin) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status === BookingStatus::SelesaiLunas || $booking->isPaid()) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan ini sudah Selesai & Lunas dan tidak bisa diubah lagi.',
                ]);
            }

            $newStatus = BookingStatus::from($data['status']);

            if ($newStatus === BookingStatus::SelesaiLunas) {
                throw ValidationException::withMessages([
                    'status' => 'Status Selesai & Lunas hanya bisa lewat proses pelunasan.',
                ]);
            }

            $newTechId = filled($data['technician_id'] ?? null) ? (int) $data['technician_id'] : null;
            $oldTechId = $booking->technician_id;

            if ($newStatus === BookingStatus::TeknisiMenuju && $newTechId === null) {
                throw ValidationException::withMessages([
                    'technician_id' => 'Tentukan teknisi dulu sebelum status Teknisi Menuju Lokasi.',
                ]);
            }

            $technician = $newTechId ? Technician::find($newTechId) : null;
            $techChanged = ($oldTechId ?? 0) !== ($newTechId ?? 0);

            if ($techChanged && $technician && ! $technician->is_active) {
                throw ValidationException::withMessages([
                    'technician_id' => 'Teknisi tersebut sedang tidak aktif.',
                ]);
            }

            // Anti-bentrok jadwal teknisi di tanggal dan jam kunjungan yang sama.
            if ($newTechId !== null && $newStatus !== BookingStatus::Dibatalkan) {
                $conflict = Booking::where('technician_id', $newTechId)
                    ->where('visit_date', $booking->visit_date->toDateString())
                    ->where('visit_time', $booking->visit_time)
                    ->where('id', '!=', $booking->id)
                    ->where('status', '!=', BookingStatus::Dibatalkan->value)
                    ->lockForUpdate()
                    ->first();

                if ($conflict) {
                    $techName = $technician?->name ?? 'Teknisi ini';
                    throw ValidationException::withMessages([
                        'technician_id' => "{$techName} sudah bertugas di pesanan {$conflict->code} pada tanggal dan jam yang sama.",
                    ]);
                }
            }

            $oldStatus = $booking->status;
            $statusChanged = $oldStatus !== $newStatus;

            if (! $statusChanged && ! $techChanged) {
                return false;
            }

            $booking->forceFill([
                'status' => $newStatus,
                'technician_id' => $newTechId,
            ])->save();

            $notes = [];
            if ($techChanged) {
                $notes[] = $technician ? 'Teknisi: ' . $technician->name : 'Teknisi dilepas';
            }
            if ($statusChanged && $newStatus === BookingStatus::Dibatalkan && blank($data['note'] ?? null)) {
                $notes[] = 'Pesanan dibatalkan oleh admin.';
            }
            if (filled($data['note'] ?? null)) {
                $notes[] = trim($data['note']);
            }

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'user_id' => $admin->id,
                'actor_label' => 'Admin: ' . ($admin->username ?: $admin->name),
                'note' => $notes ? implode(' | ', $notes) : null,
            ]);

            return true;
        });
    }
}