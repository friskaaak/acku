<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Receipt;
use App\Models\WhatsappDeliveryLog;
use App\Services\WhatsAppMessageService;
use Illuminate\Http\Request;

class WhatsAppController extends Controller
{
    /**
     * Mencatat bahwa admin MEMBUKA chat WhatsApp (status "dibuka").
     * Ini bukan bukti pesan terkirim.
     */
    public function log(Request $request, Booking $booking)
    {
        $type = $request->validate([
            'type' => ['required', 'in:konfirmasi,receipt'],
        ])['type'];

        $receiptId = null;

        if ($type === 'receipt') {
            $receipt = $booking->receipt;

            if (! $receipt || ! $booking->isPaid()) {
                return response()->json(['message' => 'Receipt belum tersedia karena pesanan belum lunas.'], 422);
            }

            $receiptId = $receipt->id;
        } elseif ($booking->isPaid()) {
            return response()->json(['message' => 'Pesanan sudah lunas. Kirim receipt, bukan konfirmasi.'], 422);
        }

        WhatsappDeliveryLog::create([
            'booking_id' => $booking->id,
            'receipt_id' => $receiptId,
            'type' => $type,
            'method' => 'link',
            'status' => 'dibuka',
            'error_message' => null,
            'user_id' => $request->user()->id,
        ]);

        return response()->json(['ok' => true]);
    }

    /** Dokumentasi dua template pesan, memakai data asli terbaru dari database. */
    public function templates(WhatsAppMessageService $messages)
    {
        $booking = Booking::with('service')->orderByDesc('id')->first();
        $receipt = Receipt::with('booking')->orderByDesc('id')->first();

        return view('admin.whatsapp.templates', [
            'booking' => $booking,
            'receipt' => $receipt,
            'confirmation' => $booking ? $messages->confirmation($booking) : null,
            'receiptMessage' => $receipt ? $messages->receipt($receipt) : null,
        ]);
    }
}