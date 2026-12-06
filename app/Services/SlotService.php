<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Technician;
use Carbon\CarbonInterface;

class SlotService
{
    /** Daftar slot untuk satu tanggal: [['time' => '09.00', 'available' => true], ...] */
    public function slotsFor(CarbonInterface $date): array
    {
        $booked = Booking::where('visit_date', $date->toDateString())
            ->where('status', '!=', BookingStatus::Dibatalkan->value)
            ->selectRaw('visit_time, count(*) as total')
            ->groupBy('visit_time')
            ->pluck('total', 'visit_time');

        $capacity = $this->dailySlotCapacity();
        $slots = [];

        foreach (config('acku.time_slots') as $time) {
            $slots[] = [
                'time' => $time,
                'available' => $this->isOpen($date, $time, (int) ($booked[$time] ?? 0), $capacity),
            ];
        }

        return $slots;
    }

    /** Cek satu slot. $lock = true dipakai di dalam transaksi saat menyimpan pesanan. */
    public function isAvailable(CarbonInterface $date, string $time, bool $lock = false): bool
    {
        if (! in_array($time, config('acku.time_slots'), true)) {
            return false;
        }

        $query = Booking::where('visit_date', $date->toDateString())
            ->where('visit_time', $time)
            ->where('status', '!=', BookingStatus::Dibatalkan->value);

        $count = $lock
            ? $query->lockForUpdate()->pluck('id')->count()
            : $query->count();

        return $this->isOpen($date, $time, $count, $this->dailySlotCapacity());
    }

    private function dailySlotCapacity(): int
    {
        $activeTechs = Technician::where('is_active', true)->count();

        return $activeTechs > 0 ? $activeTechs : (int) config('acku.slot_capacity', 2);
    }

    private function isOpen(CarbonInterface $date, string $time, int $count, int $capacity): bool
    {
        if ($count >= $capacity) {
            return false;
        }

        [$hour, $minute] = array_map('intval', explode('.', $time));
        $start = $date->copy()->setTime($hour, $minute);

        return $start->greaterThan(now()->addMinutes(config('acku.slot_lead_minutes')));
    }
}