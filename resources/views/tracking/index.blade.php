@use('App\Enums\BookingStatus')
@extends('layouts.app')

@section('title', 'Cek Status Pesanan')

@section('content')

<section class="container pt-4">
    <div class="text-center mb-4">
        <h1 class="section-title mb-1">Cek Status Pesanan</h1>
        <p class="text-secondary mb-0">Masukkan kode pesanan dan nomor WhatsApp kamu.</p>
    </div>

    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">

            {{-- Form pengecekan (selalu tampil) --}}
            <div class="card mb-4">
                <div class="card-body">
                    @if ($errors->has('lookup'))
                        <div class="alert alert-danger" role="alert">
                            <div class="fw-semibold">{{ $errors->first('lookup') }}</div>
                            @if ($errors->has('lookup_hint'))
                                <div class="small">{{ $errors->first('lookup_hint') }}</div>
                            @endif
                        </div>
                    @endif

                    <form method="POST" action="{{ route('tracking.check') }}" data-prevent-double>
                        @csrf
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="code" class="form-label">Kode Pesanan</label>
                                <input type="text" id="code" name="code" maxlength="30" autocomplete="off"
                                       placeholder="Masukkan kode pesanan" value="{{ old('code') }}"
                                       class="form-control text-uppercase @error('code') is-invalid @enderror" required>
                                <div class="invalid-feedback">{{ $errors->first('code') }}</div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="phone" class="form-label">Nomor WhatsApp</label>
                                <input type="tel" id="phone" name="phone" inputmode="tel" autocomplete="tel"
                                       placeholder="Masukkan nomor WhatsApp" value="{{ old('phone') }}"
                                       class="form-control @error('phone') is-invalid @enderror" required>
                                <div class="invalid-feedback">{{ $errors->first('phone') }}</div>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary btn-lg rounded-pill w-100">Cek Pesanan</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Hasil: hanya muncul kalau kode dan nomor cocok --}}
            @isset($booking)
                @php
                    $status = $booking->status;
                    $current = $status->step();
                    $lastUpdate = $booking->histories->last()?->created_at ?? $booking->updated_at;
                    $pk = rtrim(rtrim((string) $booking->ac_capacity, '0'), '.');
                    $isCancelled = $status === BookingStatus::Dibatalkan;
                    $isFinished = $status === BookingStatus::SelesaiLunas && $booking->isPaid();

                    $statusMessage = match ($status) {
                        BookingStatus::Diterima => 'Pesananmu sudah kami terima. Kami akan konfirmasi jadwal lewat WhatsApp.',
                        BookingStatus::Dikonfirmasi => 'Jadwal kamu sudah dikonfirmasi. Teknisi akan datang sesuai jadwal.',
                        BookingStatus::TeknisiMenuju => 'Teknisi sedang menuju lokasi kamu.',
                        BookingStatus::SedangDikerjakan => 'Teknisi sedang mengerjakan layanan AC kamu di lokasi.',
                        BookingStatus::SelesaiLunas => 'Teknisi sudah mengonfirmasi pembayaran tunai dari kamu dan pesanan telah diselesaikan.',
                        BookingStatus::Dibatalkan => 'Pesanan ini telah dibatalkan. Silakan buat pesanan baru jika masih membutuhkan teknisi.',
                    };

                    $canViewReceipt = $isFinished && $booking->receipt && \Illuminate\Support\Facades\Route::has('receipts.show');
                    $waText = 'Halo ACKU, saya mau tanya soal pesanan ' . $booking->code . '.';
                @endphp

                {{-- Status + stepper --}}
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex flex-column flex-sm-row justify-content-between gap-1 mb-4">
                            <div>
                                <div class="small text-secondary">Kode Pesanan</div>
                                <div class="h4 mb-0">{{ $booking->code }}</div>
                            </div>
                            <div class="text-sm-end">
                                <span class="badge {{ $status->badgeClass() }} fs-6 mb-1">{{ $status->label() }}</span>
                                <div class="small text-secondary">Diperbarui {{ $lastUpdate->locale('id')->translatedFormat('j M, H.i') }}</div>
                            </div>
                        </div>

                        @unless ($isCancelled)
                            <ol class="stepper mb-4">
                                @foreach (BookingStatus::progressCases() as $case)
                                    @php
                                        $n = $case->step();
                                        if ($n < $current || ($n === $current && $current === 5)) {
                                            $state = 'done'; $stateText = 'Selesai';
                                        } elseif ($n === $current) {
                                            $state = 'current'; $stateText = 'Saat ini';
                                        } else {
                                            $state = 'wait'; $stateText = 'Menunggu';
                                        }
                                    @endphp
                                    <li class="stepper-item stepper-{{ $state }}" @if ($state === 'current') aria-current="step" @endif>
                                        <span class="stepper-dot">
                                            @if ($state === 'done')
                                                <i class="bi bi-check-lg" aria-hidden="true"></i>
                                            @else
                                                {{ $n }}
                                            @endif
                                        </span>
                                        <span class="stepper-text">
                                            <span class="stepper-label">{{ $case->stepLabel() }}</span>
                                            <span class="stepper-state">{{ $stateText }}</span>
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                        @endunless

                        <p class="mb-0 {{ $isCancelled ? 'text-danger fw-medium' : '' }}">{{ $statusMessage }}</p>
                        @if ($isFinished)
                            <div class="alert alert-success border-0 mt-3 mb-0 py-2 px-3 small">
                                <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>
                                Teknisi{{ $booking->technician ? ' (' . $booking->technician->name . ')' : '' }} sudah mengonfirmasi pembayaran tunai dari pelanggan.
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Teknisi --}}
                <div class="card mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Teknisi kamu</h2>
                        @if ($booking->technician)
                            <div class="fw-semibold">{{ $booking->technician->name }}</div>
                            @if ($booking->technician->show_phone && $booking->technician->phone)
                                <div class="small text-secondary">No. WhatsApp teknisi: {{ $booking->technician->phone }}</div>
                            @endif
                        @else
                            <p class="text-secondary mb-0">Teknisi belum ditugaskan. Kami kabari lewat WhatsApp setelah jadwal dikonfirmasi.</p>
                        @endif
                    </div>
                </div>

                {{-- Ringkasan --}}
                <div class="card mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Ringkasan Pesanan</h2>
                        <dl class="row mb-0 detail-list">
                            <dt class="col-5 col-md-4">Layanan</dt><dd class="col-7 col-md-8">{{ $booking->service->name }}</dd>
                            <dt class="col-5 col-md-4">Jumlah unit</dt><dd class="col-7 col-md-8">{{ $booking->quantity }} unit</dd>
                            <dt class="col-5 col-md-4">Jenis AC</dt><dd class="col-7 col-md-8">AC {{ $booking->ac_type }} {{ $pk }} PK</dd>
                            <dt class="col-5 col-md-4">Jadwal</dt><dd class="col-7 col-md-8">{{ $booking->visit_date->locale('id')->translatedFormat('j F Y') }}, {{ $booking->visit_time }}</dd>
                            <dt class="col-5 col-md-4">Area</dt><dd class="col-7 col-md-8">{{ $booking->serviceArea->name }}</dd>
                            <dt class="col-5 col-md-4">Alamat</dt><dd class="col-7 col-md-8">{{ $booking->address }}</dd>
                            @if ($booking->complaint)
                                <dt class="col-5 col-md-4">Catatan</dt><dd class="col-7 col-md-8">{!! nl2br(e($booking->complaint)) !!}</dd>
                            @endif
                        </dl>
                        <hr>
                        @if ($isFinished && $booking->final_total !== null)
                            <div class="d-flex justify-content-between align-items-center">
                                <span>Total final</span>
                                <span class="fw-bold fs-5">{{ \App\Support\Rupiah::format($booking->final_total) }}</span>
                            </div>
                        @else
                            <div class="d-flex justify-content-between align-items-center">
                                <span>Estimasi harga</span>
                                <span class="fw-bold fs-5">
                                    {{ $booking->estimated_price !== null ? \App\Support\Rupiah::format($booking->estimated_price) : 'Harga menyesuaikan' }}
                                </span>
                            </div>
                            <p class="small text-secondary mt-2 mb-0">Harga final dikonfirmasi sebelum teknisi datang.</p>
                        @endif
                        <p class="small mt-2 mb-0"><i class="bi bi-cash-coin me-1" aria-hidden="true"></i>Pembayaran: Tunai (COD) ke teknisi setelah pekerjaan selesai.</p>
                    </div>
                </div>

                {{-- Pembayaran, receipt, dan form ulasan --}}
                @if ($isFinished)
                    <div class="card border-success mb-3">
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge text-bg-success fs-6">Lunas</span>
                                <span class="fw-semibold">Selesai &amp; dibayar tunai</span>
                            </div>
                            @if ($booking->paid_at)
                                <p class="small text-secondary mb-2">{{ $booking->paid_at->locale('id')->translatedFormat('j F Y, H.i') }} WIB</p>
                            @endif
                            <p class="mb-3">Teknisi telah mengonfirmasi pembayaran tunai dari pelanggan dan receipt resmi sudah diterbitkan.</p>
                            @if ($canViewReceipt)
                                <a class="btn btn-primary rounded-pill px-4" href="{{ route('receipts.show', $booking->receipt->access_token) }}">Lihat Receipt</a>
                            @endif
                        </div>
                    </div>

                    {{-- Rating & Ulasan Pelanggan --}}
                    <div class="card mb-3">
                        <div class="card-body">
                            @if ($booking->review)
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h2 class="h5 mb-0">Ulasan Kamu</h2>
                                    <span class="badge text-bg-light border text-secondary">Terkirim</span>
                                </div>
                                <div class="text-warning fs-5 mb-2" aria-label="Rating {{ $booking->review->rating }} dari 5">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <i class="bi {{ $i <= $booking->review->rating ? 'bi-star-fill' : 'bi-star' }}" aria-hidden="true"></i>
                                    @endfor
                                </div>
                                <p class="mb-2">{{ $booking->review->comment }}</p>
                                <p class="small text-secondary mb-0">Terima kasih atas penilaianmu untuk layanan {{ $booking->service->name }}.</p>
                            @else
                                <h2 class="h5 mb-1">Beri Rating &amp; Ulasan Layanan</h2>
                                <p class="small text-secondary mb-3">Bagikan pengalamanmu menggunakan layanan {{ $booking->service->name }} dari ACKU.</p>

                                <form method="POST" action="{{ route('tracking.review') }}" data-prevent-double>
                                    @csrf
                                    <div class="mb-3">
                                        <label class="form-label d-block">Penilaian Bintang</label>
                                        <div class="d-flex flex-wrap gap-2" role="radiogroup" aria-label="Pilih rating bintang">
                                            @php
                                                $ratingLabels = [
                                                    1 => '1 - Kurang',
                                                    2 => '2 - Cukup',
                                                    3 => '3 - Lumayan',
                                                    4 => '4 - Puas',
                                                    5 => '5 - Sangat Puas',
                                                ];
                                                $selectedRating = (int) old('rating', 5);
                                            @endphp
                                            @foreach ($ratingLabels as $val => $label)
                                                <input type="radio" class="btn-check" name="rating" id="rating-{{ $val }}"
                                                       value="{{ $val }}" @checked($selectedRating === $val) required>
                                                <label class="btn btn-outline-warning text-dark rounded-pill px-3" for="rating-{{ $val }}">
                                                    <i class="bi bi-star-fill text-warning me-1" aria-hidden="true"></i>{{ $label }}
                                                </label>
                                            @endforeach
                                        </div>
                                        @error('rating')
                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label for="comment" class="form-label">Ulasan Kamu</label>
                                        <textarea id="comment" name="comment" rows="3" maxlength="500" minlength="5"
                                                  placeholder="Ceritakan pengalamanmu (keramahan teknisi, ketepatan waktu, hasil pengerjaan)..."
                                                  class="form-control @error('comment') is-invalid @enderror" required>{{ old('comment') }}</textarea>
                                        <div class="invalid-feedback">{{ $errors->first('comment') ?: 'Tulis ulasan minimal 5 karakter.' }}</div>
                                    </div>

                                    <button type="submit" class="btn btn-primary rounded-pill px-4">
                                        <i class="bi bi-send me-1" aria-hidden="true"></i>Kirim Rating &amp; Ulasan
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @elseif (! $isCancelled)
                    <div class="alert bg-acku-soft border-0 mb-3">
                        <i class="bi bi-receipt me-1" aria-hidden="true"></i>Receipt dan form ulasan tersedia setelah pembayaran dan pekerjaan selesai.
                    </div>
                @endif

                <div class="d-grid d-md-flex gap-2 justify-content-center mb-4">
                    <a class="btn btn-outline-primary rounded-pill px-4" target="_blank" rel="noopener noreferrer"
                       href="{{ \App\Support\WhatsApp::link($waText) }}"><i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Chat via WhatsApp</a>
                    <form method="POST" action="{{ route('tracking.reset') }}" class="d-grid">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary rounded-pill px-4">Cek pesanan lain</button>
                    </form>
                </div>
            @endisset
        </div>
    </div>
</section>
@endsection