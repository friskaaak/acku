<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Receipt;
use App\Support\Rupiah;

/**
 * Satu-satunya tempat format pesan WhatsApp.
 * Jangan menulis teks pesan di controller atau Blade.
 */
class WhatsAppMessageService
{
    /** Template 1: Konfirmasi Pesanan. */
    public function confirmation(Booking $booking): string
    {
        $booking->loadMissing('service');

        $schedule = $booking->visit_date->locale('id')->translatedFormat('l, j F Y') . ', ' . $booking->visit_time;
        $price = $booking->estimated_price !== null
            ? Rupiah::format($booking->estimated_price)
            : 'Harga menyesuaikan';

        return implode("\n", [
            'Halo ' . $booking->customer_name . ', pesananmu di ACKU sudah kami terima.',
            '',
            'Kode pesanan: ' . $booking->code,
            'Layanan: ' . $booking->service->name,
            'Jumlah unit: ' . $booking->quantity . ' unit',
            'Jadwal kunjungan: ' . $schedule,
            'Estimasi harga: ' . $price,
            '(Harga final dikonfirmasi sebelum teknisi datang.)',
            'Pembayaran: Tunai (COD) ke teknisi setelah pekerjaan selesai',
            '',
            'Cek status pesanan: ' . route('tracking.form'),
        ]);
    }

    /** Template 2: Receipt. Hanya untuk pesanan yang sudah lunas (receipt sudah ada). */
    public function receipt(Receipt $receipt): string
    {
        $receipt->loadMissing('booking');

        return implode("\n", [
            'Halo ' . $receipt->customer_name . ', terima kasih sudah memakai layanan ACKU.',
            '',
            'Kode pesanan: ' . $receipt->booking->code,
            'Nomor receipt: ' . $receipt->receipt_number,
            'Total final: ' . Rupiah::format($receipt->grand_total),
            'Metode pembayaran: ' . $receipt->payment_method,
            'Status: LUNAS',
            '',
            'Lihat atau unduh receipt: ' . route('receipts.show', $receipt->access_token),
        ]);
    }
}