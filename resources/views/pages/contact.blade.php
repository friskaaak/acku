@extends('layouts.app')

@section('title', 'Kontak')

@section('content')
<section class="container pt-4">
    <h1 class="section-title text-center mb-1">Hubungi ACKU</h1>
    <p class="text-center text-secondary mb-4">Ada pertanyaan soal layanan atau pesananmu? Kami siap membantu.</p>

    <div class="row g-3 justify-content-center">
        <div class="col-12 col-lg-5">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5 mb-3">Kontak</h2>

                    <div class="mb-3">
                        <div class="small text-secondary">WhatsApp ACKU</div>
                        <div class="fs-5 fw-semibold">{{ config('acku.whatsapp.number') }}</div>
                        @if (config('acku.whatsapp.is_sample'))
                            <span class="badge text-bg-warning">Nomor contoh</span>
                        @endif
                    </div>

                    <div class="mb-3">
                        <div class="small text-secondary">Jam operasional</div>
                        @if (config('acku.operating_hours'))
                            <div>{{ config('acku.operating_hours') }}</div>
                        @else
                            <div class="text-secondary">Jam operasional belum diatur.</div>
                        @endif
                    </div>

                    <a class="btn btn-primary rounded-pill px-4" target="_blank" rel="noopener noreferrer"
                       href="{{ \App\Support\WhatsApp::link('Halo ACKU, saya mau tanya soal layanan AC.') }}">
                        <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Chat WhatsApp
                    </a>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card mb-3">
                <div class="card-body">
                    <h2 class="h5 mb-3">Area Layanan</h2>
                    @include('pages._areas', ['areas' => $areas])
                </div>
            </div>

            <div class="card bg-acku-soft">
                <div class="card-body">
                    <h2 class="h5 mb-2">Bantuan pemesanan</h2>
                    <p class="mb-2">Untuk memesan teknisi, isi form pemesanan. Setelah itu kami konfirmasi lewat WhatsApp.</p>
                    <p class="mb-0">Sudah memesan? Cek statusnya dengan kode pesanan di
                        <a href="{{ route('tracking.form') }}">Cek Pesanan</a>.</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection