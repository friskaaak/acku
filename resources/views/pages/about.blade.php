@extends('layouts.app')

@section('title', 'Tentang ACKU')

@section('content')
<section class="container pt-4">
    <h1 class="section-title text-center mb-4">Tentang ACKU</h1>

    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="card mb-3">
                <div class="card-body">
                    <h2 class="h5">Cerita singkat</h2>
                    <p class="mb-0">
                        ACKU adalah layanan pemesanan teknisi AC panggilan ke rumah. Kamu pilih layanan
                        (cuci, perbaikan, atau pasang AC), atur jadwal kunjungan, lalu teknisi datang ke alamatmu.
                        Tidak perlu antar AC ke mana-mana, dan tidak perlu membuat akun.
                    </p>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <h2 class="h5">Cara ACKU membantu kamu</h2>
                    <ol class="mb-0">
                        <li>Pesan lewat form online. Estimasi harga langsung terlihat.</li>
                        <li>Kami konfirmasi jadwal lewat WhatsApp.</li>
                        <li>Pantau pesananmu kapan saja dengan kode pesanan di Cek Pesanan.</li>
                        <li>Bayar tunai ke teknisi setelah pekerjaan selesai.</li>
                        <li>Receipt terbit setelah pembayaran dikonfirmasi lunas.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="bg-acku-soft py-5 mt-4">
    <div class="container">
        <h2 class="section-title text-center mb-4">Nilai Utama Kami</h2>
        <div class="row row-cols-1 row-cols-md-3 g-3">
            @foreach ($values as [$ikon, $judul, $isi])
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

<section class="container py-5">
    <h2 class="section-title text-center mb-4">ACKU dalam Angka</h2>
    <div class="row row-cols-1 row-cols-md-3 g-3 text-center">
        <div class="col">
            <div class="card h-100"><div class="card-body">
                <div class="display-6 fw-bold">{{ number_format($totalOrders, 0, ',', '.') }}</div>
                <div class="text-secondary">Pesanan diterima</div>
            </div></div>
        </div>
        <div class="col">
            <div class="card h-100"><div class="card-body">
                <div class="display-6 fw-bold">{{ number_format($paidOrders, 0, ',', '.') }}</div>
                <div class="text-secondary">Pesanan selesai &amp; lunas</div>
            </div></div>
        </div>
        <div class="col">
            <div class="card h-100"><div class="card-body">
                <div class="display-6 fw-bold">&ndash;</div>
                <div class="text-secondary">Rating: belum tersedia</div>
            </div></div>
        </div>
    </div>
    <p class="text-center small text-secondary mt-3 mb-0">
        Angka dihitung dari data pesanan di sistem (data contoh tidak dihitung).
        Rating belum ditampilkan karena fitur ulasan pelanggan belum ada.
    </p>

    <div class="text-center mt-4">
        <a class="btn btn-primary btn-lg rounded-pill px-5" href="{{ route('bookings.create') }}">Pesan Teknisi</a>
    </div>
</section>
@endsection