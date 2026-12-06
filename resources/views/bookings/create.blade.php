@extends('layouts.app')

@section('title', 'Pesan Teknisi AC')

@section('content')
<section class="container pt-4">
    <h1 class="section-title mb-1">Pesan Teknisi AC</h1>
    <p class="text-secondary mb-4">Isi data singkat, akan kami hubungi lewat WhatsApp</p>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            Ada data yang belum benar. Cek kolom yang ditandai merah, ya.
        </div>
    @endif

    @if (session('booking_failed'))
        <div class="mb-3">
            <button type="button" class="btn btn-danger" id="retry-submit">
                <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Coba kirim lagi
            </button>
        </div>
    @endif

    <form id="booking-form" method="POST" action="{{ route('bookings.store') }}" novalidate data-prevent-double
          data-slots-url="{{ route('bookings.slots') }}" data-old-time="{{ old('visit_time') }}"
          data-type-multipliers='@json(config("acku.ac_type_multipliers"))'
          data-capacity-multipliers='@json(config("acku.ac_capacity_multipliers"))'>
        @csrf
        <input type="hidden" name="submission_token" value="{{ $token }}">

        <div class="row g-4">
            <div class="col-12 col-lg-8">

                {{-- 1. Pilih layanan --}}
                <div class="card mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-3">1. Pilih Layanan</h2>
                        <div class="row g-3">
                            <div class="col-12 col-md-8">
                                <label for="service_id" class="form-label">Layanan</label>
                              <select id="service_id" name="service_id" class="form-select @error('service_id') is-invalid @enderror" required>
                                    <option value="">Pilih layanan</option>
                                    @foreach ($services as $s)
                                        <option value="{{ $s->id }}" data-name="{{ $s->name }}" data-price="{{ $s->base_price }}"
                                            @selected((string) $selectedServiceId === (string) $s->id)>
                                            {{ $s->name }}{{ $s->base_price === null ? ' (harga menyesuaikan)' : ' — mulai ' . \App\Support\Rupiah::format($s->base_price) }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback">{{ $errors->first('service_id') ?: 'Pilih layanan dulu, ya.' }}</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="quantity" class="form-label">Jumlah Unit</label>
                                <input type="number" id="quantity" name="quantity" min="1" max="{{ config('acku.max_units') }}"
                                       value="{{ old('quantity', 1) }}" inputmode="numeric"
                                       class="form-control @error('quantity') is-invalid @enderror" required>
                                <div class="invalid-feedback">{{ $errors->first('quantity') ?: 'Isi jumlah unit antara 1 sampai ' . config('acku.max_units') . '.' }}</div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="ac_type" class="form-label">Jenis AC</label>
                                <select id="ac_type" name="ac_type" class="form-select @error('ac_type') is-invalid @enderror" required>
                                    <option value="">Pilih jenis AC</option>
                                    @foreach (config('acku.ac_types') as $type)
                                        <option value="{{ $type }}" @selected(old('ac_type') === $type)>{{ $type }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback">{{ $errors->first('ac_type') ?: 'Pilih jenis AC.' }}</div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="ac_capacity" class="form-label">Kapasitas (PK)</label>
                                <select id="ac_capacity" name="ac_capacity" class="form-select @error('ac_capacity') is-invalid @enderror" required>
                                    <option value="">Pilih kapasitas</option>
                                    @foreach (config('acku.ac_capacities') as $pk)
                                        <option value="{{ $pk }}" @selected((string) old('ac_capacity') === (string) $pk)>{{ $pk }} PK</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback">{{ $errors->first('ac_capacity') ?: 'Pilih kapasitas AC.' }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Data kamu --}}
                <div class="card mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-3">2. Data Kamu</h2>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="customer_name" class="form-label">Nama</label>
                                <input type="text" id="customer_name" name="customer_name" maxlength="100" autocomplete="name"
                                       placeholder="Nama Anda" value="{{ old('customer_name') }}"
                                       class="form-control @error('customer_name') is-invalid @enderror" required minlength="2">
                                <div class="invalid-feedback">{{ $errors->first('customer_name') ?: 'Nama wajib diisi.' }}</div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="customer_phone" class="form-label">No. WhatsApp</label>
                                <input type="tel" id="customer_phone" name="customer_phone" inputmode="tel" autocomplete="tel"
                                       placeholder="08123456789" value="{{ old('customer_phone') }}"
                                       class="form-control @error('customer_phone') is-invalid @enderror" required>
                                <div class="invalid-feedback">{{ $errors->first('customer_phone') ?: 'Nomor WhatsApp tidak valid. Contoh: 081234567890.' }}</div>
                            </div>
                            <div class="col-12">
                                <label for="service_area_id" class="form-label">Kecamatan/Area</label>
                                <select id="service_area_id" name="service_area_id" class="form-select @error('service_area_id') is-invalid @enderror" required>
                                    <option value="">Pilih area</option>
                                    @foreach ($areas as $area)
                                        <option value="{{ $area->id }}" @selected((string) old('service_area_id') === (string) $area->id)>
                                            {{ $area->name }}{{ $area->is_sample ? ' (contoh)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text">
                                    Layanan tersedia untuk area tertentu.
                                    @if ($hasSampleAreas) Pilihan area di tampilan ini hanya contoh. @endif
                                </div>
                                <div class="invalid-feedback">{{ $errors->first('service_area_id') ?: 'Pilih area layananmu.' }}</div>
                            </div>
                            <div class="col-12">
                                <label for="address" class="form-label">Alamat Lengkap</label>
                                <textarea id="address" name="address" rows="3" maxlength="500" minlength="10" autocomplete="street-address"
                                          class="form-control @error('address') is-invalid @enderror" required>{{ old('address') }}</textarea>
                                <div class="invalid-feedback">{{ $errors->first('address') ?: 'Tulis alamat selengkap mungkin (minimal 10 karakter).' }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3. Jadwal --}}
                <div class="card mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-3">3. Jadwal Kunjungan</h2>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="visit_date" class="form-label">Tanggal</label>
                                <input type="date" id="visit_date" name="visit_date" min="{{ $minDate }}" max="{{ $maxDate }}"
                                       value="{{ old('visit_date') }}"
                                       class="form-control @error('visit_date') is-invalid @enderror" required>
                                <div class="invalid-feedback">{{ $errors->first('visit_date') ?: 'Pilih tanggal kunjungan.' }}</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label d-block">Pilih Jam Kunjungan</label>
                                <div id="slot-message" class="text-secondary small mb-2">Pilih tanggal dulu untuk melihat jam yang tersedia.</div>
                                <div id="slot-box" class="row g-2"></div>
                                <div id="slot-error" class="text-danger small mt-2 {{ $errors->has('visit_time') ? '' : 'd-none' }}">
                                    {{ $errors->first('visit_time') ?: 'Pilih salah satu jam yang tersedia.' }}
                                </div>
                            </div>
                            <div class="col-12">
                                <label for="complaint" class="form-label">Keluhan atau Catatan (Opsional)</label>
                                <textarea id="complaint" name="complaint" rows="3" maxlength="1000"
                                          class="form-control @error('complaint') is-invalid @enderror">{{ old('complaint') }}</textarea>
                                <div class="invalid-feedback">{{ $errors->first('complaint') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Ringkasan --}}
            <div class="col-12 col-lg-4">
                <div class="summary-sticky">
                    <div class="card mb-3">
                        <div class="card-body">
                            <h2 class="h5 mb-3">Ringkasan Pesanan</h2>
                            <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Layanan</span><span id="sum-service" class="fw-semibold text-end">-</span></div>
                            <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Jenis &amp; Kapasitas</span><span id="sum-spec" class="fw-semibold text-end">-</span></div>
                            <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Harga / Unit</span><span id="sum-unit-price" class="fw-semibold text-end">-</span></div>
                            <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Jumlah Unit</span><span id="sum-qty" class="fw-semibold">-</span></div>
                            <hr>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span>Estimasi Harga</span>
                                <span id="estimate-price" class="fw-bold fs-5">-</span>
                            </div>
                            <p class="small text-secondary mb-3">Estimasi otomatis menyesuaikan jenis AC, kapasitas PK, dan jumlah unit. Harga final dikonfirmasi sebelum teknisi datang.</p>
                            <p class="small mb-3"><i class="bi bi-cash-coin me-1" aria-hidden="true"></i>Bayar tunai (COD) ke teknisi setelah pekerjaan selesai.</p>
                            <button type="submit" class="btn btn-primary btn-lg rounded-pill w-100">Kirim Pesanan</button>
                        </div>
                    </div>

                    <div class="card bg-acku-soft">
                        <div class="card-body">
                            <h2 class="h6 mb-2">Setelah Kirim</h2>
                            <ol class="mb-0 ps-3 small">
                                <li>Kami konfirmasi lewat WhatsApp</li>
                                <li>Teknisi datang sesuai jadwal</li>
                                <li>Bayar setelah pekerjaan selesai</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/booking-form.js') }}"></script>
@endpush