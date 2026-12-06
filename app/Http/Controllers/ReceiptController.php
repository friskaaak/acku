<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Receipt;
use App\Services\WhatsAppMessageService;
use App\Support\WhatsApp;
use Barryvdh\DomPDF\Facade\Pdf;

class ReceiptController extends Controller
{
    public function show(string $token, WhatsAppMessageService $messages)
    {
        $receipt = $this->findOrFail($token);

        return response()
            ->view('receipts.show', [
                'receipt' => $receipt,
                'waShareUrl' => WhatsApp::shareLink($messages->receipt($receipt)),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    public function pdf(string $token)
    {
        $receipt = $this->findOrFail($token);

        $filename = 'receipt-' . preg_replace('/[^A-Za-z0-9\-]/', '', $receipt->receipt_number) . '.pdf';

        return Pdf::loadView('receipts.pdf', ['receipt' => $receipt])
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    /**
     * Receipt hanya bisa dibuka dengan token acak, dan hanya jika pesanan
     * benar-benar Selesai & Lunas. Selain itu 404 (tanpa membocorkan alasannya).
     */
    private function findOrFail(string $token): Receipt
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{40}$/', $token) === 1, 404);

        $receipt = Receipt::with(['items', 'booking'])
            ->where('access_token', $token)
            ->first();

        abort_if($receipt === null, 404);

        $booking = $receipt->booking;
        abort_unless(
            $booking && $booking->isPaid() && $booking->status === BookingStatus::SelesaiLunas,
            404
        );

        return $receipt;
    }
}