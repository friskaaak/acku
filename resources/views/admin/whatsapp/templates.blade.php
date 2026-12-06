@extends('admin.layouts.admin')

@section('title', 'Template WhatsApp')

@section('content')
<div class="container py-4">
    <h1 class="h3 mb-1">Template Pesan WhatsApp</h1>
    <p class="text-secondary">Format pesan yang dipakai untuk konfirmasi pesanan dan receipt. Isinya diambil dari satu tempat (<code>WhatsAppMessageService</code>).</p>

    <div class="alert alert-warning small">
        <strong>Penting:</strong> pesan dikirim lewat tautan chat WhatsApp. Admin masih perlu menekan kirim di WhatsApp.
        Selama aplikasi berjalan lokal (<code>{{ parse_url(config('app.url'), PHP_URL_HOST) }}</code>), tautan di dalam pesan
        hanya bisa dibuka di komputer ini. Tautan publik membutuhkan domain atau deployment.
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <h2 class="h5">Template 1: Konfirmasi Pesanan</h2>
            <p class="small text-secondary">
                Variabel: nama pelanggan, kode pesanan, layanan, jumlah unit, jadwal kunjungan, estimasi harga, tautan Cek Status Pesanan.
                Pembayaran selalu tertulis Tunai (COD).
            </p>
            @if ($confirmation)
                <div class="wa-chat-bg">
                    <div class="wa-bubble">{{ $confirmation }}</div>
                </div>
                <p class="small text-secondary mt-2 mb-0">Contoh memakai data pesanan {{ $booking->code }}.</p>
            @else
                <p class="text-secondary">Belum ada pesanan untuk dijadikan contoh.</p>
            @endif
        </div>

        <div class="col-12 col-lg-6">
            <h2 class="h5">Template 2: Receipt</h2>
            <p class="small text-secondary">
                Variabel: nama pelanggan, kode pesanan, nomor receipt, total final, metode pembayaran, tautan receipt.
                Hanya dipakai setelah pesanan lunas.
            </p>
            @if ($receiptMessage)
                <div class="wa-chat-bg">
                    <div class="wa-bubble">{{ $receiptMessage }}</div>
                </div>
                <p class="small text-secondary mt-2 mb-0">Contoh memakai receipt {{ $receipt->receipt_number }}.</p>
            @else
                <p class="text-secondary">Belum ada receipt untuk dijadikan contoh.</p>
            @endif
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-body">
            <h2 class="h5">Pengiriman otomatis</h2>
            <p class="mb-2">Saat ini belum ada pengiriman otomatis. Agar WhatsApp terkirim sendiri dibutuhkan:</p>
            <ul class="mb-2">
                <li>WhatsApp Business Platform (Cloud API) dari Meta, atau penyedia resmi lain.</li>
                <li>Akun bisnis terverifikasi dan nomor yang terdaftar di platform tersebut.</li>
                <li>Template pesan yang disetujui penyedia (pesan ke pelanggan di luar jendela percakapan wajib memakai template).</li>
                <li>Token API yang disimpan di <code>.env</code>, bukan di kode.</li>
            </ul>
            <p class="small text-secondary mb-0">
                Tabel log sudah menyediakan status <code>terkirim</code> dan <code>gagal</code> untuk dipakai setelah integrasi ada.
            </p>
        </div>
    </div>
</div>
@endsection