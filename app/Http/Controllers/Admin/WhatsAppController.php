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
    public function log(Request $request, Booking $booking)
    {
        $type = $request->validate([
            'type' => ['required', 'in:konfirmasi,pengingat_pelanggan,info_teknisi,receipt'],
        ])['type'];

        $receiptId = null;

        if ($type === 'receipt') {
            $receipt = $booking->receipt;

            if (! $receipt || ! $booking->isPaid()) {
                return response()->json(['message' => 'Receipt belum tersedia karena pesanan belum lunas.'], 422);
            }

            $receiptId = $receipt->id;
        } elseif ($type === 'info_teknisi') {
            if (! $booking->technician || blank($booking->technician->phone)) {
                return response()->json(['message' => 'Teknisi belum ditugaskan atau nomor WhatsApp teknisi kosong.'], 422);
            }
        } elseif ($booking->isPaid()) {
            return response()->json(['message' => 'Pesanan sudah lunas. Kirim receipt, bukan konfirmasi/pengingat.'], 422);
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

    public function templates(WhatsAppMessageService $messages)
    {
        $booking = Booking::with(['service', 'serviceArea', 'technician'])->orderByDesc('id')->first();
        $receipt = Receipt::with('booking')->orderByDesc('id')->first();

        return view('admin.whatsapp.templates', [
            'booking' => $booking,
            'receipt' => $receipt,
            'confirmation' => $booking ? $messages->confirmation($booking) : null,
            'customerReminder' => $booking ? $messages->customerReminder($booking) : null,
            'technicianAssignment' => $booking ? $messages->technicianAssignment($booking) : null,
            'receiptMessage' => $receipt ? $messages->receipt($receipt) : null,
        ]);
    }
}