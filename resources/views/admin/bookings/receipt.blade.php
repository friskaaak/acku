@extends('admin.layouts.admin')

@section('title', 'Receipt ' . $receipt->receipt_number)

@section('content')
@php
    $lastReceiptLog = $booking->whatsappLogs()->where('type', 'receipt')->latest('id')->first();
@endphp

<div class="container pt-4 no-print">
    <a href="{{ route('admin.bookings.show', $booking) }}" class="small text-decoration-none">&larr; Kembali ke detail pesanan</a>

    <div class="alert bg-acku-soft border-0 my-3">
        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
        Ini pratinjau receipt yang sama dengan yang dilihat pelanggan.
        @if ($lastReceiptLog)
            Chat WhatsApp untuk receipt terakhir dibuka {{ $lastReceiptLog->created_at->locale('id')->translatedFormat('j M Y, H.i') }}.
            Sistem tidak bisa memastikan pesan terkirim. Gunakan tombol kirim ulang kalau perlu.
        @else
            Receipt sudah siap dikirim. Klik <strong>Kirim Receipt via WhatsApp</strong> di bawah, lalu tekan kirim di WhatsApp.
        @endif
    </div>
</div>

@include('admin.bookings._whatsapp', ['booking' => $booking])

<div class="container pb-4">
    @include('receipts._document', ['receipt' => $receipt])
</div>
@endsection