<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Exceptions\BookingAlreadyPaid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettleBookingRequest;
use App\Http\Requests\Admin\UpdateBookingRequest;
use App\Models\Booking;
use App\Models\Technician;
use App\Services\BookingStatusService;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    private const PER_PAGE = 5; // naikkan jadi 10 kalau data sudah banyak

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = BookingStatus::tryFrom((string) $request->query('status', ''));

        $query = Booking::with(['service', 'technician'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            // 0812..., +62812..., 62812... -> bagian inti nomor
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

        return view('admin.bookings.index', [
            'bookings' => $query->paginate(self::PER_PAGE)->withQueryString(),
            'q' => $q,
            'status' => $status?->value,
            'statusOptions' => BookingStatus::options(),
        ]);
    }

    public function show(Booking $booking)
    {
        $booking->load(['service', 'serviceArea', 'technician', 'histories.user', 'costItems', 'receipt']);

        $technicians = Technician::where('is_active', true)
            ->orWhere('id', $booking->technician_id)
            ->orderBy('name')
            ->get();

        $statusChoices = [];
        foreach ([BookingStatus::Diterima, BookingStatus::Dikonfirmasi, BookingStatus::TeknisiMenuju] as $s) {
            $statusChoices[$s->value] = $s->label();
        }

        return view('admin.bookings.show', [
            'booking' => $booking,
            'technicians' => $technicians,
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

    /** Tandai lunas (tunai) dan terbitkan receipt. */
    public function settle(SettleBookingRequest $request, Booking $booking, PaymentService $payments)
    {
        try {
            $receipt = $payments->settle($booking, $request->validated(), $request->user());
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