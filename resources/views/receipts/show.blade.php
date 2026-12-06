@extends('layouts.app')

@section('title', 'Receipt ' . $receipt->receipt_number)

@section('content')
<div class="container py-4">
    <div class="text-center mb-3 no-print">
        <h1 class="h3 mb-0">Receipt Pembayaran</h1>
    </div>

    @include('receipts._document', ['receipt' => $receipt])

    <div class="no-print d-grid d-md-flex gap-2 justify-content-center mt-4">
        <a class="btn btn-primary rounded-pill px-4" href="{{ route('receipts.pdf', $receipt->access_token) }}">
            <i class="bi bi-download me-1" aria-hidden="true"></i>Unduh PDF
        </a>
        <button type="button" class="btn btn-outline-primary rounded-pill px-4" onclick="window.print()">
            <i class="bi bi-printer me-1" aria-hidden="true"></i>Cetak
        </button>
        <a class="btn btn-outline-primary rounded-pill px-4" target="_blank" rel="noopener noreferrer" href="{{ $waShareUrl }}">
            <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Kirim ke WhatsApp
        </a>
    </div>

    <p class="no-print text-center text-secondary small mt-3 mb-1">
        Tombol WhatsApp membuka WhatsApp dengan pesan siap kirim. Pesan baru terkirim setelah kamu menekan kirim di WhatsApp.
    </p>

    @if (app()->environment('local'))
        <div class="no-print alert alert-warning small mx-auto mt-3" style="max-width: 720px;">
            Aplikasi masih berjalan lokal, jadi tautan receipt di pesan WhatsApp hanya bisa dibuka di komputer ini.
            Agar bisa dibuka dari perangkat lain, aplikasi perlu di-deploy dengan domain.
        </div>
    @endif

    <p class="no-print text-center small mt-3 mb-0">
        <a href="{{ url('/cek-pesanan') }}">Kembali ke Cek Pesanan</a>
    </p>
</div>
@endsection