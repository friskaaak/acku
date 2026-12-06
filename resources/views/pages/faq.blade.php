@extends('layouts.app')

@section('title', 'FAQ')

@section('content')
@php
    $waFaq = 'Halo ACKU, saya masih bingung dan mau tanya soal layanan AC.';
    $waLate = 'Halo ACKU, teknisi belum datang sesuai jadwal. Kode pesanan saya: ';
@endphp

<section class="container pt-4">
    <h1 class="section-title text-center mb-1">Pertanyaan yang Sering Ditanyakan</h1>
    <p class="text-center text-secondary mb-4">Jawaban singkat untuk hal yang paling sering ditanyakan.</p>

    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="accordion" id="faqAccordion">

                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1" aria-expanded="true" aria-controls="faq1">
                            Area mana saja yang dilayani ACKU?
                        </button>
                    </h2>
                    <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            @include('pages._areas', ['areas' => $areas])
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2" aria-expanded="false" aria-controls="faq2">
                            Apakah layanan ACKU memiliki garansi?
                        </button>
                    </h2>
                    <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            @if (config('acku.warranty.days') > 0)
                                Ya, ada garansi pengerjaan {{ config('acku.warranty.days') }} hari.
                                {{ config('acku.warranty.terms') }}
                            @else
                                Informasi garansi belum diatur. Silakan tanya ACKU lewat WhatsApp.
                            @endif
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3" aria-expanded="false" aria-controls="faq3">
                            Bayar pakai apa?
                        </button>
                    </h2>
                    <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Pembayaran dilakukan secara tunai langsung ke teknisi setelah pekerjaan selesai.
                            Saat ini ACKU hanya menerima pembayaran tunai (COD).
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4" aria-expanded="false" aria-controls="faq4">
                            Kapan receipt saya terbit?
                        </button>
                    </h2>
                    <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Receipt diterbitkan setelah pembayaran dikonfirmasi lunas oleh admin.
                            Receipt dapat dikirim melalui WhatsApp dan diakses melalui halaman
                            <a href="{{ route('tracking.form') }}">Cek Pesanan</a>.
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5" aria-expanded="false" aria-controls="faq5">
                            Apakah jadwal kunjungan bisa diubah?
                        </button>
                    </h2>
                    <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Bisa dicoba. Hubungi ACKU lewat
                            <a href="{{ \App\Support\WhatsApp::link('Halo ACKU, saya mau tanya soal mengubah jadwal kunjungan. Kode pesanan saya: ') }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                            dan sebutkan kode pesananmu. Perubahan jadwal bergantung pada ketersediaan jadwal.
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq6" aria-expanded="false" aria-controls="faq6">
                            Berapa lama proses pengerjaan AC?
                        </button>
                    </h2>
                    <div id="faq6" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Lamanya bergantung pada jenis layanan, jumlah unit, dan kondisi AC. Teknisi akan menyampaikan
                            perkiraan waktu setelah memeriksa AC kamu. Kami tidak menetapkan durasi pasti di awal.
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq7" aria-expanded="false" aria-controls="faq7">
                            Bagaimana cara cek pesanan?
                        </button>
                    </h2>
                    <div id="faq7" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Buka halaman <a href="{{ route('tracking.form') }}">Cek Pesanan</a>, lalu masukkan kode pesanan
                            (contoh format: ACKU-XXXXXX) dan nomor WhatsApp yang kamu pakai saat memesan.
                            Kamu tidak perlu membuat akun.
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq8" aria-expanded="false" aria-controls="faq8">
                            Bagaimana jika teknisi belum datang sesuai jadwal?
                        </button>
                    </h2>
                    <div id="faq8" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Cek dulu statusnya di <a href="{{ route('tracking.form') }}">Cek Pesanan</a>. Kalau masih belum jelas,
                            hubungi ACKU lewat
                            <a href="{{ \App\Support\WhatsApp::link($waLate) }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                            dengan menyebut kode pesananmu, supaya kami bisa memeriksanya.
                        </div>
                    </div>
                </div>

            </div>

            <div class="cta-box text-center p-4 mt-4">
                <h2 class="h4">Masih bingung? Tanya ACKU.</h2>
                <a class="btn btn-primary rounded-pill px-4 mt-2" target="_blank" rel="noopener noreferrer"
                   href="{{ \App\Support\WhatsApp::link($waFaq) }}">
                    <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Chat WhatsApp
                </a>
            </div>
        </div>
    </div>
</section>
@endsection