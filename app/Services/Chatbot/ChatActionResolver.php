<?php

namespace App\Services\Chatbot;

use App\Support\WhatsApp;
use Illuminate\Support\Facades\Route;

/** Membuat tombol aksi dari route yang benar-benar ada (bukan dari teks buatan model). */
class ChatActionResolver
{
    public function resolve(string $pesan, array $hits, bool $butuhAdmin): array
    {
        $kunci = [];
        $tambah = function (string $k) use (&$kunci) {
            if (! in_array($k, $kunci, true)) {
                $kunci[] = $k;
            }
        };

        foreach (array_slice($hits, 0, 2) as $hit) {
            switch ($hit['item']->category) {
                case 'harga':
                case 'layanan':
                    $tambah('pesan');
                    $tambah('layanan');
                    break;
                case 'pemesanan':
                case 'jadwal':
                case 'area':
                    $tambah('pesan');
                    break;
                case 'status':
                case 'receipt':
                    $tambah('cek');
                    break;
                case 'faq':
                case 'garansi':
                    $tambah('faq');
                    break;
                case 'kontak':
                    $butuhAdmin = true;
                    break;
            }
        }

        $n = ' ' . strtolower((string) preg_replace('/[^a-z0-9]+/i', ' ', $pesan)) . ' ';

        if (preg_match('/\b(cek|status|lacak|receipt|nota)\b/', $n)) {
            $tambah('cek');
        }
        if (preg_match('/\b(pesan|memesan|booking|order|panggil)\b/', $n)) {
            $tambah('pesan');
        }
        if (preg_match('/\b(harga|biaya|layanan|tarif)\b/', $n)) {
            $tambah('layanan');
        }

        // Tombol hubungi admin selalu muat kalau dibutuhkan, sisanya maksimal 3 tombol.
        $kunci = array_slice($kunci, 0, $butuhAdmin ? 2 : 3);

        if ($butuhAdmin) {
            $kunci[] = WhatsApp::ackuNumber() !== null ? 'wa' : 'kontak';
        }

        return $this->build($kunci);
    }

    /** Membuat tombol dari daftar kunci. */
    public function build(array $kunci): array
    {
        $hasil = [];

        foreach ($kunci as $k) {
            $aksi = match ($k) {
                'layanan' => $this->rute('Lihat Layanan', 'services.index'),
                'pesan' => $this->rute('Pesan Sekarang', 'bookings.create'),
                'cek' => $this->rute('Cek Status Pesanan', 'tracking.form'),
                'faq' => $this->rute('Lihat FAQ', 'pages.faq'),
                'kontak' => $this->rute('Halaman Kontak', 'pages.contact'),
                'wa' => $this->whatsapp(),
                default => null,
            };

            if ($aksi !== null) {
                $hasil[] = $aksi;
            }
        }

        return $hasil;
    }

    private function rute(string $label, string $nama): ?array
    {
        if (! Route::has($nama)) {
            return null;
        }

        return ['label' => $label, 'url' => route($nama, [], false), 'external' => false];
    }

    private function whatsapp(): ?array
    {
        if (WhatsApp::ackuNumber() === null) {
            return null; // jangan membuat tombol dengan nomor yang tidak ada
        }

        return [
            'label' => 'Hubungi WhatsApp',
            'url' => WhatsApp::link('Halo ACKU, saya mau tanya soal layanan AC.'),
            'external' => true,
        ];
    }
}