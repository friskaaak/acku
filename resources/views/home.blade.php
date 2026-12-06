@extends('layouts.app')

@section('title', 'Teknisi AC Panggilan ke Rumah')

@section('content')

{{-- Hero --}}
<section class="container pt-4">
    <div class="hero p-4 p-lg-5">
        <div class="row align-items-center g-4">
            <div class="col-12 col-lg-6">
                <h1 class="display-5 text-uppercase">AC bermasalah?<br>Serahkan pada ACKU</h1>
                <p class="lead">Pesan teknisi AC untuk perbaikan, perawatan, dan pemasangan AC langsung ke rumah Anda.</p>
                <div class="d-grid d-sm-flex gap-2">
                    <a class="btn btn-primary btn-lg rounded-pill px-4" href="{{ url('/pesan') }}">Pesan Teknisi</a>
                    <a class="btn btn-outline-primary btn-lg rounded-pill px-4" href="{{ url('/layanan') }}">Lihat Layanan</a>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div class="hero-visual">
                    @if (file_exists(public_path('images/hero.jpg')))
                        <img src="{{ asset('images/hero.jpg') }}" alt="Teknisi AC ACKU">
                    @else
                        <i class="bi bi-snow2" aria-hidden="true"></i>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

@include('partials.cod-garansi')

{{-- Layanan --}}
<section class="container py-5">
    <h2 class="section-title text-center mb-4">Layanan ACKU</h2>

    @if ($services->isEmpty())
        <p class="text-center text-secondary">Layanan belum tersedia saat ini.</p>
    @else
        <div class="row row-cols-1 row-cols-md-3 g-3">
            @foreach ($services as $service)
                @include('partials.service-card', ['service' => $service])
            @endforeach
        </div>
        <div class="text-center mt-4">
            <a class="btn btn-outline-primary rounded-pill px-4" href="{{ url('/layanan') }}">Lihat semua layanan</a>
        </div>
    @endif
</section>

{{-- Kenapa pilih ACKU --}}
<section class="bg-acku-soft py-5">
    <div class="container">
        <h2 class="section-title text-center mb-4">Kenapa pilih ACKU?</h2>
        @php
            $alasan = config('values.items');
        @endphp
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
            @foreach ($alasan as [$ikon, $judul, $isi])
                <div class="col">
                    <div class="card h-100 text-center">
                        <div class="card-body">
                            <span class="icon-circle mb-3"><i class="bi {{ $ikon }}" aria-hidden="true"></i></span>
                            <h3 class="h6">{{ $judul }}</h3>
                            <p class="small text-secondary mb-0">{{ $isi }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Cara kerja (target link navbar #cara-kerja) --}}
<section class="container py-5" id="cara-kerja">
    <h2 class="section-title text-center mb-4">Cara Kerja ACKU</h2>
    @php
        $langkah = [
            ['Pilih Layanan', 'Pilih cuci, perbaikan, atau pasang AC sesuai kebutuhanmu.'],
            ['Atur Jadwal', 'Tentukan tanggal dan jam kunjungan yang tersedia.'],
            ['Teknisi Datang', 'Teknisi datang sesuai jadwal. Bayar tunai setelah pekerjaan selesai.'],
        ];
    @endphp
    <div class="row row-cols-1 row-cols-md-3 g-4">
        @foreach ($langkah as $i => [$judul, $isi])
            <div class="col text-center">
                <span class="step-number mb-3">{{ $i + 1 }}</span>
                <h3 class="h5">{{ $judul }}</h3>
                <p class="text-secondary mb-0">{{ $isi }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- Testimoni --}}
@if (count($testimonials))
<section class="container pb-5">
    <h2 class="section-title text-center mb-2">Kata Pelanggan</h2>
    @if (! empty($isSampleTestimonials))
        <p class="text-center text-secondary small mb-4">
            <span class="badge text-bg-warning">Contoh</span>
            Testimoni di bawah ini contoh tampilan, bukan ulasan pelanggan nyata.
        </p>
    @else
        <p class="text-center text-secondary small mb-4">Ulasan asli pelanggan yang telah menggunakan layanan ACKU.</p>
    @endif
    <div class="row row-cols-1 row-cols-md-3 g-3">
        @foreach ($testimonials as $t)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="text-warning mb-2" aria-label="Rating {{ $t['rating'] }} dari 5">
                            @for ($i = 1; $i <= 5; $i++)
                                <i class="bi {{ $i <= $t['rating'] ? 'bi-star-fill' : 'bi-star' }}" aria-hidden="true"></i>
                            @endfor
                        </div>
                        <p class="mb-3 flex-grow-1">{{ $t['text'] }}</p>
                        <div>
                            <p class="fw-semibold mb-0">{{ $t['name'] }}</p>
                            @if (! empty($t['service']))
                                <span class="small text-secondary">Layanan: {{ $t['service'] }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- CTA akhir --}}
<section class="container pb-4">
    <div class="cta-box text-center p-4 p-lg-5">
        <h2 class="h3">AC Kamu Bermasalah?</h2>
        <p class="mb-4">Booking ACKU Sekarang!</p>
        <a class="btn btn-primary btn-lg rounded-pill px-5" href="{{ url('/pesan') }}">Pesan Sekarang</a>
    </div>
</section>

@endsection