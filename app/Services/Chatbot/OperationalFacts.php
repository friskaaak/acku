<?php

namespace App\Services\Chatbot;

use App\Models\Service;
use App\Models\ServiceArea;
use App\Support\Rupiah;
use App\Support\WhatsApp;
use Illuminate\Support\Collection;

/**
 * Fakta operasional AKTUAL dari database dan config: sumber utama jawaban chatbot.
 * Tidak ada angka yang ditulis permanen di sini.
 */
class OperationalFacts
{
    public function services(): Collection
    {
        return Service::where('is_active', true)->orderBy('sort_order')->get();
    }

    public function pricesText(): string
    {
        $layanan = $this->services();

        if ($layanan->isEmpty()) {
            return 'Daftar layanan belum tersedia.';
        }

        $baris = $layanan->map(function ($s) {
            $harga = $s->base_price !== null
                ? Rupiah::startingFrom($s->base_price) . ' per unit'
                : 'harga menyesuaikan setelah pemeriksaan';

            return '- ' . $s->name . ': ' . $harga;
        })->implode("\n");

        return "Harga awal layanan (estimasi per unit; harga final dikonfirmasi sebelum teknisi datang):\n" . $baris;
    }

    public function areasText(): string
    {
        $area = ServiceArea::where('is_active', true)->orderBy('name')->get();

        if ($area->isEmpty()) {
            return 'Daftar area layanan belum diatur. Sarankan pelanggan menghubungi admin untuk memastikan alamatnya terjangkau.';
        }

        $teks = 'Area layanan saat ini: ' . $area->pluck('name')->implode(', ') . '.';

        if ($area->contains('is_sample', true)) {
            $teks .= ' (Catatan: daftar area ini belum final. Sarankan pelanggan memastikan ke admin.)';
        }

        return $teks;
    }

    public function warrantyText(): string
    {
        $hari = (int) config('acku.warranty.days');

        if ($hari <= 0) {
            return 'Informasi garansi belum diatur.';
        }

        return 'Garansi pengerjaan ' . $hari . ' hari. ' . trim((string) config('acku.warranty.terms'));
    }

    public function hoursText(): string
    {
        $jam = trim((string) config('acku.operating_hours'));

        return $jam !== '' ? 'Jam operasional: ' . $jam : 'Jam operasional belum diatur.';
    }

    public function contactText(): string
    {
        if (WhatsApp::ackuNumber() === null) {
            $nomor = 'Nomor WhatsApp ACKU belum diatur.';
        } else {
            $nomor = 'WhatsApp ACKU: ' . config('acku.whatsapp.number');

            if (config('acku.whatsapp.is_sample')) {
                $nomor .= ' (nomor contoh, belum nomor resmi)';
            }
        }

        return $nomor . "\n" . $this->hoursText();
    }

    public function slotsText(): string
    {
        return 'Jam kunjungan di form pemesanan: ' . implode(', ', (array) config('acku.time_slots'))
            . '. Jam yang penuh atau sudah lewat tampil sebagai tidak tersedia dan tidak bisa dipilih. '
            . 'Ketersediaan jam pada tanggal tertentu hanya bisa dilihat di form pemesanan. '
            . 'Pemesanan bisa untuk tanggal hari ini sampai ' . (int) config('acku.max_days_ahead') . ' hari ke depan.';
    }

    public function paymentText(): string
    {
        return 'Pembayaran hanya tunai (COD) langsung ke teknisi setelah pekerjaan selesai. '
            . 'Tidak ada pembayaran lewat QRIS, transfer bank, kartu kredit, atau e-wallet. '
            . 'Hanya admin ACKU yang dapat menandai pembayaran lunas, dan receipt terbit setelah itu.';
    }

    /** Semua fakta dalam satu blok untuk system instruction. */
    public function forPrompt(): string
    {
        return implode("\n\n", [
            "LAYANAN DAN HARGA:\n" . $this->pricesText(),
            "AREA LAYANAN:\n" . $this->areasText(),
            "GARANSI:\n" . $this->warrantyText(),
            "KONTAK DAN JAM OPERASIONAL:\n" . $this->contactText(),
            "JADWAL KUNJUNGAN:\n" . $this->slotsText(),
            "PEMBAYARAN:\n" . $this->paymentText(),
            "BATAS PEMESANAN:\nMaksimal " . (int) config('acku.max_units') . ' unit per pesanan.',
            "HALAMAN DI WEBSITE:\nLayanan, Form Pemesanan, Cek Pesanan, FAQ, Kontak, Tentang.",
        ]);
    }

    /** Tambahan angka aktual untuk jawaban cadangan dari knowledge base (saat Gemini gagal). */
    public function extraFor(string $kategori): ?string
    {
        return match ($kategori) {
            'harga', 'layanan' => $this->pricesText(),
            'area' => $this->areasText(),
            'garansi' => $this->warrantyText(),
            'kontak' => $this->contactText(),
            'jadwal' => $this->slotsText(),
            default => null,
        };
    }
}