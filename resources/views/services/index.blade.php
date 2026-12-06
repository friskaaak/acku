@extends('layouts.app')

@section('title', 'Layanan ACKU')

@section('content')
<section class="container pt-4">
    <h1 class="section-title text-center mb-1">Layanan ACKU</h1>
    <p class="text-center text-secondary mb-4">Pilih layanan yang kamu butuhkan</p>

    @if ($services->isEmpty())
        <p class="text-center text-secondary">Layanan belum tersedia saat ini.</p>
    @else
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
            @foreach ($services as $service)
                @include('partials.service-card', ['service' => $service])
            @endforeach
        </div>
        <p class="text-center text-secondary small mt-4 mb-0">
            Harga di atas adalah harga awal per unit. Harga final dikonfirmasi sebelum teknisi datang.
        </p>
    @endif
</section>

@include('partials.cod-garansi')
@endsection