<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Services\BookingService;
use App\Services\SlotService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Services\WhatsAppMessageService;
use App\Support\WhatsApp;
use Barryvdh\DomPDF\Facade\Pdf;
use Throwable;

class BookingController extends Controller
{
    public function create(Request $request)
    {
        $services = Service::where('is_active', true)->orderBy('sort_order')->get();
        $areas = ServiceArea::where('is_active', true)->orderBy('name')->get();

        $preselected = $services->firstWhere('slug', $request->query('layanan'));
        $selectedServiceId = old('service_id', $preselected?->id);

        // Token sekali pakai untuk mencegah pesanan ganda.
        $token = (string) Str::uuid();
        $tokens = session('booking_tokens', []);
        $tokens[$token] = now()->timestamp;
        session(['booking_tokens' => array_slice($tokens, -10, null, true)]);

        return view('bookings.create', [
            'services' => $services,
            'areas' => $areas,
            'selectedServiceId' => $selectedServiceId,
            'token' => $token,
            'minDate' => now()->toDateString(),
            'maxDate' => now()->addDays(config('acku.max_days_ahead'))->toDateString(),
            'hasSampleAreas' => $areas->contains('is_sample', true),
        ]);
    }

    public function store(StoreBookingRequest $request, BookingService $bookings)
    {
        $token = (string) $request->input('submission_token');

        // Token ini sudah dipakai: pesanan sudah tersimpan, arahkan ke halaman berhasil.
        $done = session('booking_done', []);
        if (isset($done[$token])) {
            session(['booking_success_id' => $done[$token]]);

            return redirect()->route('bookings.success');
        }

        $tokens = session('booking_tokens', []);
        if (! isset($tokens[$token])) {
            return back()->withInput()->with('error', 'Form sudah kedaluwarsa. Data kamu masih ada, silakan kirim ulang.');
        }

        try {
            $booking = $bookings->create($request->validated());
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()
                ->with('booking_failed', true)
                ->with('error', 'Pesanan belum berhasil diproses. Data kamu masih tersimpan di form, coba kirim lagi ya.');
        }

        unset($tokens[$token]);
        $done[$token] = $booking->id;
        session([
            'booking_tokens' => $tokens,
            'booking_done' => array_slice($done, -5, null, true),
            'booking_success_id' => $booking->id,
        ]);

        return redirect()
            ->route('bookings.success')
            ->with('auto_open_wa', true);
    }

    /** JSON ketersediaan slot untuk satu tanggal. */
    public function slots(Request $request, SlotService $slots)
    {
        $validated = $request->validate([
            'tanggal' => [
                'required', 'date_format:Y-m-d', 'after_or_equal:today',
                'before_or_equal:' . now()->addDays(config('acku.max_days_ahead'))->toDateString(),
            ],
        ], [
            'tanggal.*' => 'Tanggal tidak valid atau di luar rentang yang bisa dipesan.',
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $validated['tanggal'], config('app.timezone'))->startOfDay();

        return response()->json([
            'date' => $validated['tanggal'],
            'slots' => $slots->slotsFor($date),
        ]);
    }

    public function success(WhatsAppMessageService $messages)
    {
        $id = session('booking_success_id');
        $booking = $id ? Booking::with(['service', 'serviceArea'])->find($id) : null;

        if (! $booking) {
            return redirect()->route('home')
                ->with('info', 'Kode pesanan hanya tampil sesaat setelah kamu memesan. Untuk melihat status, pakai Cek Pesanan.');
        }

        $waCustomerUrl = WhatsApp::link($messages->bookingSlip($booking), $booking->customer_phone);

        return view('bookings.success', [
            'booking' => $booking,
            'waCustomerUrl' => $waCustomerUrl,
        ]);
    }

    public function receiptPdf()
    {
        $id = session('booking_success_id');
        $booking = $id ? Booking::with(['service', 'serviceArea'])->find($id) : null;

        if (! $booking) {
            return redirect()->route('home')
                ->with('info', 'Bukti pemesanan hanya bisa diunduh sesaat setelah memesan.');
        }

        $filename = 'bukti-pesanan-' . preg_replace('/[^A-Za-z0-9\-]/', '', $booking->code) . '.pdf';

        return Pdf::loadView('bookings.receipt-pdf', ['booking' => $booking])
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }
}