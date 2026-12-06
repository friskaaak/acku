<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use App\Enums\BookingStatus;
use App\Models\Review;

class TrackingController extends Controller
{
    private const MAX_FAILED = 5;       // percobaan gagal
    private const DECAY_SECONDS = 600;  // dalam 10 menit
    private const SESSION_MINUTES = 30; // lama hasil bisa dibuka lagi

    public function form()
    {
        return view('tracking.index');
    }

    public function check(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:25'],
        ], [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute terlalu panjang.',
        ], [
            'code' => 'Kode pesanan',
            'phone' => 'Nomor WhatsApp',
        ]);

        $phone = WhatsApp::normalize($request->input('phone'));
        if ($phone === null) {
            return back()->withInput()->withErrors([
                'phone' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            ]);
        }

        $key = 'cek-pesanan:' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_FAILED)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withInput()->withErrors([
                'lookup' => 'Terlalu banyak percobaan. Coba lagi dalam ' . max($minutes, 1) . ' menit.',
            ]);
        }

        $code = $this->normalizeCode($request->input('code'));

        // Kode dan nomor harus cocok sekaligus.
        $booking = $code
            ? Booking::where('code', $code)->where('customer_phone', $phone)->first()
            : null;

        if (! $booking) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            // Pesan sama untuk semua kemungkinan penyebab (tidak membocorkan kepemilikan kode).
            return back()->withInput()->withErrors([
                'lookup' => 'Kode atau nomor WhatsApp tidak cocok.',
                'lookup_hint' => 'Periksa lagi kode pesanan dan nomor WhatsApp yang dipakai saat memesan, ya.',
            ]);
        }

        RateLimiter::clear($key);
        session(['tracking' => ['id' => $booking->id, 'at' => now()->timestamp]]);

        return redirect()->route('tracking.result');
    }

    public function result()
    {
        $tracking = session('tracking');

        if (! $tracking || now()->timestamp - $tracking['at'] > self::SESSION_MINUTES * 60) {
            session()->forget('tracking');

            return redirect()->route('tracking.form');
        }

        $booking = Booking::with(['service', 'serviceArea', 'technician', 'histories', 'receipt', 'review'])
            ->find($tracking['id']);

        if (! $booking) {
            session()->forget('tracking');

            return redirect()->route('tracking.form');
        }

        return response()
            ->view('tracking.index', ['booking' => $booking])
            ->header('Cache-Control', 'no-store, private');
    }

    public function reset()
    {
        session()->forget('tracking');

        return redirect()->route('tracking.form');
    }
    
    public function storeReview(Request $request)
    {
        $tracking = session('tracking');

        if (! $tracking || now()->timestamp - $tracking['at'] > self::SESSION_MINUTES * 60) {
            session()->forget('tracking');

            return redirect()->route('tracking.form');
        }

        $booking = Booking::with('review')->find($tracking['id']);

        if (! $booking) {
            session()->forget('tracking');

            return redirect()->route('tracking.form');
        }

        if ($booking->status !== BookingStatus::SelesaiLunas || ! $booking->isPaid()) {
            return redirect()
                ->route('tracking.result')
                ->with('error', 'Rating hanya bisa diberikan setelah layanan selesai dan lunas.');
        }

        if ($booking->review) {
            return redirect()
                ->route('tracking.result')
                ->with('info', 'Kamu sudah memberikan rating untuk pesanan ini.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'rating.required' => 'Pilih jumlah bintang rating dulu, ya.',
            'rating.min' => 'Rating minimal 1 bintang.',
            'rating.max' => 'Rating maksimal 5 bintang.',
            'comment.required' => 'Tulis ulasan singkat tentang layanan kami, ya.',
            'comment.min' => 'Ulasan minimal :min karakter.',
            'comment.max' => 'Ulasan maksimal :max karakter.',
        ]);

        Review::create([
            'booking_id' => $booking->id,
            'service_id' => $booking->service_id,
            'customer_name' => $booking->customer_name,
            'rating' => (int) $validated['rating'],
            'comment' => trim($validated['comment']),
            'is_visible' => true,
        ]);

        return redirect()
            ->route('tracking.result')
            ->with('success', 'Terima kasih! Rating dan ulasanmu berhasil dikirim.');
    }

    /** "acku 7k3pq9", "ACKU-7K3PQ9", "acku7k3pq9" semuanya menjadi ACKU-7K3PQ9. */
    private function normalizeCode(string $raw): ?string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $raw));

        if (strlen($clean) === 10 && str_starts_with($clean, 'ACKU')) {
            return 'ACKU-' . substr($clean, 4);
        }

        return null;
    }
}