<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BookingAlreadyPaid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettleBookingRequest;
use App\Http\Requests\Admin\UpdateBookingRequest;
use App\Models\Booking;
use App\Models\Technician;
use App\Services\BookingStatusService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BookingController extends Controller
{
    private const PER_PAGE = 10;

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = BookingStatus::tryFrom((string) $request->query('status', ''));

        $query = Booking::with(['service', 'technician'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $phoneCore = preg_replace('/^(62|0)/', '', preg_replace('/\D+/', '', $q));

            $query->where(function ($w) use ($like, $phoneCore) {
                $w->where('code', 'like', $like);
                if ($phoneCore !== '' && strlen($phoneCore) >= 3) {
                    $w->orWhere('customer_phone', 'like', '%' . $phoneCore . '%');
                }
            });
        }

        if ($status) {
            $query->where('status', $status->value);
        }

        $today = now()->toDateString();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $stats = [
            'pending_count' => Booking::where('status', BookingStatus::Diterima->value)->count(),
            'today_visits' => Booking::where('visit_date', $today)
                ->where('status', '!=', BookingStatus::Dibatalkan->value)
                ->count(),
            'today_revenue' => (int) Booking::where('payment_status', PaymentStatus::Lunas->value)
                ->whereDate('paid_at', $today)
                ->sum('final_total'),
            'month_revenue' => (int) Booking::where('payment_status', PaymentStatus::Lunas->value)
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->sum('final_total'),
            'month_paid_count' => Booking::where('payment_status', PaymentStatus::Lunas->value)
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->count(),
        ];

        $todayBookings = Booking::with(['service', 'serviceArea', 'technician', 'whatsappLogs'])
            ->where('visit_date', $today)
            ->whereIn('status', [
                BookingStatus::Diterima->value,
                BookingStatus::Dikonfirmasi->value,
                BookingStatus::TeknisiMenuju->value,
                BookingStatus::SedangDikerjakan->value,
            ])
            ->orderBy('visit_time')
            ->orderBy('id')
            ->get();

        return view('admin.bookings.index', [
            'bookings' => $query->paginate(self::PER_PAGE)->withQueryString(),
            'q' => $q,
            'status' => $status?->value,
            'statusOptions' => BookingStatus::options(),
            'stats' => $stats,
            'todayBookings' => $todayBookings,
        ]);
    }

    public function show(Booking $booking)
    {
        $booking->load(['service', 'serviceArea', 'technician', 'histories.user', 'costItems', 'receipt']);

        $technicians = Technician::where('is_active', true)
            ->orWhere('id', $booking->technician_id)
            ->orderBy('name')
            ->get();

        // Berlaku hanya di tanggal kunjungan yang sama:
        // Teknisi tidak bisa dipakai ke pesanan lain di hari yang sama selama pesanan yang sedang dia tangani belum Selesai & Lunas (dan belum Dibatalkan).
        // Jika harinya beda, teknisi tetap bisa digunakan.
        $sameDayActiveBookings = Booking::where('visit_date', $booking->visit_date->toDateString())
            ->where('id', '!=', $booking->id)
            ->whereNotIn('status', [
                BookingStatus::Dibatalkan->value,
                BookingStatus::SelesaiLunas->value,
            ])
            ->where('payment_status', '!=', PaymentStatus::Lunas->value)
            ->whereNotNull('technician_id')
            ->get(['technician_id', 'visit_time', 'code']);

        $busyTechIds = [];
        $sameDaySchedules = [];

        foreach ($sameDayActiveBookings as $other) {
            $busyTechIds[$other->technician_id] = "{$other->code} (jam {$other->visit_time}, belum lunas)";
            $sameDaySchedules[$other->technician_id][] = $other->visit_time;
        }

        $statusChoices = [];
        foreach ([
            BookingStatus::Diterima,
            BookingStatus::Dikonfirmasi,
            BookingStatus::TeknisiMenuju,
            BookingStatus::SedangDikerjakan,
            BookingStatus::Dibatalkan,
        ] as $s) {
            $statusChoices[$s->value] = $s->label();
        }

        return view('admin.bookings.show', [
            'booking' => $booking,
            'technicians' => $technicians,
            'busyTechIds' => $busyTechIds,
            'sameDaySchedules' => $sameDaySchedules,
            'statusChoices' => $statusChoices,
        ]);
    }

    public function update(UpdateBookingRequest $request, Booking $booking, BookingStatusService $service)
    {
        $changed = $service->update($booking, $request->validated(), $request->user());

        return redirect()
            ->route('admin.bookings.show', $booking)
            ->with($changed ? 'success' : 'info', $changed ? 'Perubahan berhasil disimpan.' : 'Tidak ada yang berubah.');
    }

    /** Tandai lunas (tunai), simpan foto dokumentasi bila ada, dan terbitkan receipt. */
    public function settle(SettleBookingRequest $request, Booking $booking, PaymentService $payments)
    {
        $data = $request->validated();

        if ($request->hasFile('before_photo')) {
            $data['before_photo_path'] = Storage::disk('public')->putFile('booking-photos', $request->file('before_photo'));
        }
        if ($request->hasFile('after_photo')) {
            $data['after_photo_path'] = Storage::disk('public')->putFile('booking-photos', $request->file('after_photo'));
        }

        try {
            $receipt = $payments->settle($booking, $data, $request->user());
        } catch (BookingAlreadyPaid $e) {
            return redirect()
                ->route('admin.bookings.show', $booking)
                ->with('info', 'Pesanan ini sudah lunas sebelumnya. Tidak ada pelunasan baru yang dibuat.');
        }

        return redirect()
            ->route('admin.bookings.receipt', $booking)
            ->with('success', 'Pesanan ditandai Selesai & Lunas. Receipt ' . $receipt->receipt_number . ' sudah dibuat.');
    }

    /** Pratinjau receipt (tampilan sama dengan yang dilihat pelanggan). */
    public function receipt(Booking $booking)
    {
        $receipt = $booking->receipt;

        if (! $receipt) {
            return redirect()
                ->route('admin.bookings.show', $booking)
                ->with('error', 'Receipt belum ada karena pesanan belum lunas.');
        }

        $receipt->load(['items', 'booking']);

        return view('admin.bookings.receipt', ['booking' => $booking, 'receipt' => $receipt]);
    }
}