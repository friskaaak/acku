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


    /** Bukti pemesanan langsung untuk disimpan ke WhatsApp pelanggan saat baru memesan. */
    public function bookingSlip(Booking $booking): string
    {
        $booking->loadMissing(['service', 'serviceArea']);

        $pk = rtrim(rtrim((string) $booking->ac_capacity, '0'), '.');
        $schedule = $booking->visit_date->locale('id')->translatedFormat('l, j F Y') . ', ' . $booking->visit_time;
        $price = $booking->estimated_price !== null
            ? Rupiah::format($booking->estimated_price)
            : 'Harga menyesuaikan';

        return implode("\n", [
            '*BUKTI PEMESANAN ACKU*',
            'Simpan pesan ini agar kode pesanan tidak hilang.',
            '',
            'Kode Pesanan: *' . $booking->code . '*',
            'Nama: ' . $booking->customer_name,
            'Layanan: ' . $booking->service->name . ' (' . $booking->quantity . ' unit, AC ' . $booking->ac_type . ' ' . $pk . ' PK)',
            'Jadwal: ' . $schedule,
            'Area: ' . $booking->serviceArea->name,
            'Alamat: ' . $booking->address,
            'Estimasi Harga: ' . $price,
            'Pembayaran: Tunai (COD) setelah pekerjaan selesai',
            '',
            'Cek status pesanan kapan saja:',
            route('tracking.form'),
        ]);
    }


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
    /** Template 3: Pengingat Kunjungan untuk Pelanggan. */
    public function customerReminder(Booking $booking): string
    {
        $booking->loadMissing(['service', 'technician']);

        $schedule = $booking->visit_date->locale('id')->translatedFormat('l, j F Y') . ', pukul ' . $booking->visit_time;
        $techLine = $booking->technician
            ? 'Teknisi bertugas: ' . $booking->technician->name
            : 'Teknisi ACKU akan segera menghubungi sebelum berangkat.';

        return implode("\n", [
            'Halo ' . $booking->customer_name . ', ini pengingat jadwal layanan ACKU untuk pesanan *' . $booking->code . '*.',
            '',
            'Layanan: ' . $booking->service->name . ' (' . $booking->quantity . ' unit)',
            'Jadwal kunjungan: ' . $schedule,
            $techLine,
            '',
            'Mohon pastikan ada yang berada di lokasi saat teknisi tiba. Terima kasih!',
        ]);
    }

    /** Template 4: Pengingat & Detail Tugas Lapangan untuk Teknisi. */
    public function technicianAssignment(Booking $booking): string
    {
        $booking->loadMissing(['service', 'serviceArea', 'technician']);

        $pk = rtrim(rtrim((string) $booking->ac_capacity, '0'), '.');
        $schedule = $booking->visit_date->locale('id')->translatedFormat('l, j F Y') . ', pukul ' . $booking->visit_time;
        $price = $booking->estimated_price !== null
            ? Rupiah::format($booking->estimated_price)
            : 'Harga menyesuaikan di lokasi';
        $techName = $booking->technician?->name ?? 'Rekan Teknisi';

        $lines = [
            'Halo ' . $techName . ', berikut jadwal & detail tugas ACKU:',
            '',
            'Kode Pesanan: *' . $booking->code . '*',
            'Jadwal: *' . $schedule . '*',
            'Layanan: ' . $booking->service->name . ' (' . $booking->quantity . ' unit, AC ' . $booking->ac_type . ' ' . $pk . ' PK)',
            'Pelanggan: ' . $booking->customer_name,
            'WA Pelanggan: https://wa.me/' . $booking->customer_phone,
            'Area: ' . $booking->serviceArea->name,
            'Alamat: ' . $booking->address,
        ];

        if ($booking->complaint) {
            $lines[] = 'Keluhan/Catatan: ' . $booking->complaint;
        }

        $lines[] = 'Estimasi Tagihan COD: ' . $price;
        $lines[] = '';
        $lines[] = 'Harap konfirmasi ke pelanggan sebelum berangkat dan kabari admin setelah selesai.';

        return implode("\n", $lines);
    }
}