@extends('layouts.app')

@section('title', 'Pesanan Berhasil')

@section('content')
@php
    $firstName = \Illuminate\Support\Str::of($booking->customer_name)->before(' ');
    $pk = rtrim(rtrim((string) $booking->ac_capacity, '0'), '.');
    $phoneLocal = '0' . substr($booking->customer_phone, 2);
    $waText = 'Halo ACKU, saya sudah memesan dengan kode ' . $booking->code . '. Mohon konfirmasi jadwalnya ya.';
@endphp

<section class="container pt-4">
    <div class="text-center mb-4">
        <i class="bi bi-check-circle-fill success-icon" aria-hidden="true"></i>
        <h1 class="h2 mt-2">Pesanan Berhasil Dikirim!</h1>
        <p class="text-secondary mb-0">Terima kasih, {{ $firstName }}! Kami akan menghubungi kamu lewat WhatsApp.</p>
    </div>

    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">

            <div class="card bg-acku-soft text-center mb-3">
                <div class="card-body">
                    <div class="small text-secondary">Kode Pesanan</div>
                    <div class="code-display my-1">{{ $booking->code }}</div>
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" id="copy-code" data-code="{{ $booking->code }}">
                        <i class="bi bi-clipboard" aria-hidden="true"></i> <span>Salin Kode</span>
                    </button>
                    <p class="small mb-0 mt-2">Simpan kode ini untuk cek status pesanan.</p>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <h2 class="h5 mb-3">Detail Pesanan</h2>
                    <dl class="row mb-0 detail-list">
                        <dt class="col-5 col-md-4">Layanan</dt><dd class="col-7 col-md-8">{{ $booking->service->name }}</dd>
                        <dt class="col-5 col-md-4">Jumlah unit</dt><dd class="col-7 col-md-8">{{ $booking->quantity }} unit</dd>
                        <dt class="col-5 col-md-4">Jenis AC</dt><dd class="col-7 col-md-8">AC {{ $booking->ac_type }} {{ $pk }} PK</dd>
                        <dt class="col-5 col-md-4">Tanggal kunjungan</dt><dd class="col-7 col-md-8">{{ $booking->visit_date->locale('id')->translatedFormat('j F Y') }}</dd>
                        <dt class="col-5 col-md-4">Jam kunjungan</dt><dd class="col-7 col-md-8">{{ $booking->visit_time }}</dd>
                        <dt class="col-5 col-md-4">Nama</dt><dd class="col-7 col-md-8">{{ $booking->customer_name }}</dd>
                        <dt class="col-5 col-md-4">No. WhatsApp</dt><dd class="col-7 col-md-8">{{ $phoneLocal }}</dd>
                        <dt class="col-5 col-md-4">Area</dt><dd class="col-7 col-md-8">{{ $booking->serviceArea->name }}</dd>
                        <dt class="col-5 col-md-4">Alamat</dt><dd class="col-7 col-md-8">{{ $booking->address }}</dd>
                        @if ($booking->complaint)
                            <dt class="col-5 col-md-4">Catatan</dt><dd class="col-7 col-md-8">{!! nl2br(e($booking->complaint)) !!}</dd>
                        @endif
                    </dl>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <span>Estimasi harga</span>
                        <span class="fw-bold fs-5">
                            {{ $booking->estimated_price !== null ? \App\Support\Rupiah::format($booking->estimated_price) : 'Harga menyesuaikan' }}
                        </span>
                    </div>
                    <p class="small text-secondary mt-2 mb-0">Harga final dikonfirmasi sebelum teknisi datang.</p>
                    <p class="small mt-2 mb-0"><i class="bi bi-cash-coin me-1" aria-hidden="true"></i><strong>Metode Pembayaran:</strong> Tunai (COD) ke teknisi setelah pekerjaan selesai.</p>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <h2 class="h5 mb-3">Langkah berikutnya</h2>
                    <ol class="mb-0 ps-3">
                        <li>Kami konfirmasi lewat WhatsApp</li>
                        <li>Teknisi datang sesuai jadwal</li>
                        <li>Bayar tunai setelah pekerjaan selesai.</li>
                    </ol>
                </div>
            </div>

           <div class="d-grid d-md-flex flex-wrap gap-2 justify-content-center mb-3">
                <a class="btn btn-primary rounded-pill px-4" target="_blank" rel="noopener noreferrer"
                   href="{{ $waCustomerUrl }}"><i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Kirim ke WhatsApp Saya</a>
                <a class="btn btn-outline-primary rounded-pill px-4"
                   href="{{ route('bookings.receipt.pdf') }}"><i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Download Bukti (PDF)</a>
                <a class="btn btn-outline-primary rounded-pill px-4" target="_blank" rel="noopener noreferrer"
                   href="{{ \App\Support\WhatsApp::link($waText) }}"><i class="bi bi-headset me-1" aria-hidden="true"></i>Chat Admin</a>
                <a class="btn btn-outline-primary rounded-pill px-4" href="{{ url('/cek-pesanan') }}">Cek Status Pesanan</a>
            </div>

            <p class="text-center small text-secondary">
                Butuh bantuan? Chat ACKU di {{ config('acku.whatsapp.number') }}{{ config('acku.whatsapp.is_sample') ? ' (contoh kontak)' : '' }}.
            </p>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    var btn = document.getElementById('copy-code');
    if (!btn) return;
    var label = btn.querySelector('span');

    function done(text) {
        label.textContent = text;
        setTimeout(function () { label.textContent = 'Salin Kode'; }, 2000);
    }
    function fallback(code) {
        var t = document.createElement('textarea');
        t.value = code; t.style.position = 'fixed'; t.style.opacity = '0';
        document.body.appendChild(t); t.select();
        var ok = false;
        try { ok = document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(t);
        done(ok ? 'Tersalin!' : 'Salin manual, ya');
    }

    btn.addEventListener('click', function () {
        var code = btn.dataset.code;
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(code).then(function () { done('Tersalin!'); }, function () { fallback(code); });
        } else {
            fallback(code);
        }
    });
    @if (session('auto_open_wa'))
    window.open(@json($waCustomerUrl), '_blank', 'noopener,noreferrer');
    @endif
})();
</script>
@endpush