@extends('admin.layouts.admin')

@section('title', 'Detail ' . $booking->code)

@section('content')
@php
    use App\Enums\BookingStatus;

    $pk = rtrim(rtrim((string) $booking->ac_capacity, '0'), '.');
    $phoneLocal = '0' . substr($booking->customer_phone, 2);
    $isCancelled = $booking->status === BookingStatus::Dibatalkan;
    $locked = $booking->isPaid() || $booking->status === BookingStatus::SelesaiLunas;
    $statusOk = in_array($booking->status, [BookingStatus::Dikonfirmasi, BookingStatus::TeknisiMenuju], true);
    $canSettle = ! $locked && ! $isCancelled && $booking->technician_id && $statusOk;
    $waText = 'Halo ' . $booking->customer_name . ', ini ACKU. Kami mau menghubungi soal pesanan ' . $booking->code . '.';
    $extraRows = array_values(old('extras', [['name' => '', 'amount' => '']]));
    if (count($extraRows) === 0) {
        $extraRows = [['name' => '', 'amount' => '']];
    }

    $settleHasErrors = $errors->hasAny([
        'settle', 'service_price', 'extras', 'extras.*',
        'discount', 'discount_percent', 'completion_notes',
        'before_photo', 'after_photo', 'price_confirmed', 'cash_confirmed',
    ]);
    $openSettleTab = ! $locked && ! $isCancelled && ($settleHasErrors || old('service_price') !== null);
@endphp

<div class="container py-4">
    <a href="{{ route('admin.bookings.index') }}" class="small text-decoration-none">&larr; Kembali ke daftar pesanan</a>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 my-3">
        <div>
            <h1 class="h3 mb-1">{{ $booking->code }}</h1>
            <span class="badge {{ $booking->status->badgeClass() }}">{{ $booking->status->label() }}</span>
            <span class="badge {{ $booking->payment_status->badgeClass() }}">Pembayaran: {{ $booking->payment_status->label() }}</span>
            @if ($booking->is_sample)<span class="badge text-bg-warning">Data contoh</span>@endif

            @if ($locked)
                <div class="small text-success fw-medium mt-2">
                    <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>
                    Teknisi{{ $booking->technician ? ' (' . $booking->technician->name . ')' : '' }} sudah mengonfirmasi pembayaran tunai dari pelanggan.
                </div>
            @endif
        </div>
        <a class="btn btn-outline-primary rounded-pill px-4" target="_blank" rel="noopener noreferrer"
           href="{{ \App\Support\WhatsApp::link($waText, $booking->customer_phone) }}">
            <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Chat WhatsApp Pelanggan
        </a>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="card mb-3">
                <div class="card-body">
                    <h2 class="h5 mb-3">Data Pesanan</h2>
                    <dl class="row mb-0 detail-list">
                        <dt class="col-5 col-md-4">Nama</dt><dd class="col-7 col-md-8">{{ $booking->customer_name }}</dd>
                        <dt class="col-5 col-md-4">No. WhatsApp</dt><dd class="col-7 col-md-8">{{ $phoneLocal }}</dd>
                        <dt class="col-5 col-md-4">Alamat</dt><dd class="col-7 col-md-8">{{ $booking->address }} ({{ $booking->serviceArea->name }})</dd>
                        <dt class="col-5 col-md-4">Layanan</dt><dd class="col-7 col-md-8">{{ $booking->service->name }}</dd>
                        <dt class="col-5 col-md-4">Jumlah unit</dt><dd class="col-7 col-md-8">{{ $booking->quantity }} unit</dd>
                        <dt class="col-5 col-md-4">Jenis AC</dt><dd class="col-7 col-md-8">AC {{ $booking->ac_type }} {{ $pk }} PK</dd>
                        <dt class="col-5 col-md-4">Jadwal</dt><dd class="col-7 col-md-8">{{ $booking->visit_date->locale('id')->translatedFormat('l, j F Y') }}, {{ $booking->visit_time }}</dd>
                        <dt class="col-5 col-md-4">Keluhan</dt><dd class="col-7 col-md-8">{!! $booking->complaint ? nl2br(e($booking->complaint)) : '-' !!}</dd>
                        <dt class="col-5 col-md-4">Estimasi harga</dt>
                        <dd class="col-7 col-md-8">{{ $booking->estimated_price !== null ? \App\Support\Rupiah::format($booking->estimated_price) : 'Harga menyesuaikan' }}</dd>
                        <dt class="col-5 col-md-4">Harga final</dt>
                        <dd class="col-7 col-md-8">{{ $booking->final_total !== null ? \App\Support\Rupiah::format($booking->final_total) : 'Belum ditentukan' }}</dd>
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h2 class="h5 mb-3">Riwayat Status</h2>
                    <ul class="timeline mb-0">
                        @foreach ($booking->histories->reverse() as $h)
                            <li>
                                <div class="fw-semibold">
                                    @if ($h->from_status && $h->from_status !== $h->to_status)
                                        {{ $h->from_status->label() }} &rarr; {{ $h->to_status->label() }}
                                    @elseif ($h->from_status)
                                        {{ $h->to_status->label() }} (status tetap)
                                    @else
                                        {{ $h->to_status->label() }}
                                    @endif
                                </div>
                                <div class="small text-secondary">
                                    {{ $h->created_at->locale('id')->translatedFormat('j M Y, H.i') }} &middot; {{ $h->actor_label }}
                                </div>
                                @if ($h->note)<div class="small">{{ $h->note }}</div>@endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            {{-- Pemisah tab agar Kelola Pesanan dan Penyelesaian tidak tercampur --}}
            <ul class="nav nav-pills nav-fill gap-2 p-2 bg-light border rounded-3 mb-3" id="bookingActionTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ ! $openSettleTab ? 'active' : '' }}" id="tab-kelola-btn"
                            data-bs-toggle="pill" data-bs-target="#pane-kelola" type="button"
                            role="tab" aria-controls="pane-kelola" aria-selected="{{ ! $openSettleTab ? 'true' : 'false' }}">
                        <i class="bi bi-sliders me-1" aria-hidden="true"></i>1. Kelola Pesanan
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $openSettleTab ? 'active' : '' }}" id="tab-selesai-btn"
                            data-bs-toggle="pill" data-bs-target="#pane-selesai" type="button"
                            role="tab" aria-controls="pane-selesai" aria-selected="{{ $openSettleTab ? 'true' : 'false' }}">
                        <i class="bi bi-cash-coin me-1" aria-hidden="true"></i>2. Penyelesaian
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="bookingActionTabsContent">
                {{-- TAB 1: Kelola teknisi dan status jadwal --}}
                <div class="tab-pane fade {{ ! $openSettleTab ? 'show active' : '' }}" id="pane-kelola"
                     role="tabpanel" aria-labelledby="tab-kelola-btn" tabindex="0">
                    <div class="card">
                        <div class="card-body">
                            <h2 class="h5 mb-1">Kelola Pesanan</h2>
                            <p class="small text-secondary mb-3">Atur penugasan teknisi dan progres jadwal kunjungan.</p>

                            @if ($locked || $isCancelled)
                                <div class="alert bg-acku-soft border-0 mb-0">
                                    <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                    @if ($isCancelled)
                                        Pesanan ini sudah <strong>Dibatalkan</strong> dan tidak dapat diubah lagi.
                                    @else
                                        Pesanan sudah <strong>Selesai &amp; Lunas</strong> karena teknisi telah mengonfirmasi pembayaran tunai dari pelanggan.
                                        @if ($booking->paid_at)
                                            <div class="small mt-1">Dilunasi {{ $booking->paid_at->locale('id')->translatedFormat('j M Y, H.i') }} WIB.</div>
                                        @endif
                                        @if ($booking->receipt)
                                            <a class="btn btn-primary btn-sm rounded-pill px-3 mt-2"
                                               href="{{ route('admin.bookings.receipt', $booking) }}">Lihat Receipt</a>
                                        @endif
                                    @endif
                                </div>
                            @else
                                <form method="POST" action="{{ route('admin.bookings.update', $booking) }}" data-prevent-double>
                                    @csrf
                                    @method('PATCH')

                                    <div class="mb-3">
                                        <label for="technician_id" class="form-label">Teknisi</label>
                                        <select id="technician_id" name="technician_id"
                                                class="form-select @error('technician_id') is-invalid @enderror">
                                            <option value="">Belum ditugaskan</option>
                                            @foreach ($technicians as $t)
                                                @php
                                                    $busyCode = $busyTechIds[$t->id] ?? null;
                                                    $otherTimes = $sameDaySchedules[$t->id] ?? [];
                                                @endphp
                                                <option value="{{ $t->id }}"
                                                    @disabled($busyCode !== null)
                                                    @selected((string) old('technician_id', $booking->technician_id) === (string) $t->id)>
                                                    {{ $t->name }}{{ $t->is_active ? '' : ' (tidak aktif)' }}{{ $busyCode ? " — Sudah bertugas di {$busyCode}" : ($otherTimes ? ' (Ada jadwal lain jam: ' . implode(', ', $otherTimes) . ')' : '') }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback">{{ $errors->first('technician_id') }}</div>
                                        <div class="form-text">Teknisi yang sudah punya jadwal di tanggal &amp; jam yang sama otomatis dikunci agar tidak bentrok.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="status" class="form-label">Status pesanan</label>
                                        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                                            @foreach ($statusChoices as $value => $label)
                                                <option value="{{ $value }}" @selected(old('status', $booking->status->value) === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback">{{ $errors->first('status') }}</div>
                                        <div class="form-text">Untuk pelunasan setelah pekerjaan selesai, pindah ke tab <strong>2. Penyelesaian</strong>.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="note" class="form-label">Catatan (opsional)</label>
                                        <input type="text" id="note" name="note" maxlength="255" value="{{ old('note') }}"
                                               class="form-control @error('note') is-invalid @enderror">
                                        <div class="invalid-feedback">{{ $errors->first('note') }}</div>
                                    </div>

                                    <button type="submit" class="btn btn-primary w-100 rounded-pill">Simpan Perubahan</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- TAB 2: Penyelesaian dan pembayaran tunai --}}
                <div class="tab-pane fade {{ $openSettleTab ? 'show active' : '' }}" id="pane-selesai"
                     role="tabpanel" aria-labelledby="tab-selesai-btn" tabindex="0">
                    <div class="card {{ $canSettle ? 'border-success' : '' }}">
                        <div class="card-body">
                            <h2 class="h5 mb-1">Penyelesaian &amp; Pembayaran Tunai</h2>
                            <p class="small text-secondary mb-3">Digunakan setelah pekerjaan selesai dan teknisi mengonfirmasi pembayaran dari pelanggan.</p>

                            @if ($locked)
                                <div class="alert alert-success border-0 mb-0">
                                    <div class="fw-semibold mb-1">
                                        <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Pembayaran Telah Dikonfirmasi
                                    </div>
                                    <p class="small mb-2">
                                        Teknisi{{ $booking->technician ? ' (' . $booking->technician->name . ')' : '' }} sudah mengonfirmasi penerimaan pembayaran tunai dari pelanggan.
                                    </p>
                                    @if ($booking->receipt)
                                        <a class="btn btn-success btn-sm rounded-pill px-3"
                                           href="{{ route('admin.bookings.receipt', $booking) }}">Lihat Receipt</a>
                                    @endif

                                    {{-- Foto dokumentasi sebelum & sesudah pengerjaan --}}
                                    @if ($booking->before_photo_path || $booking->after_photo_path)
                                        <div class="row g-2 mt-3">
                                            @if ($booking->before_photo_path)
                                                <div class="col-6">
                                                    <div class="small fw-semibold mb-1">Foto Sebelum</div>
                                                    <a href="{{ asset('storage/' . $booking->before_photo_path) }}" target="_blank" rel="noopener">
                                                        <img src="{{ asset('storage/' . $booking->before_photo_path) }}" alt="Foto sebelum pengerjaan" class="img-fluid rounded border">
                                                    </a>
                                                </div>
                                            @endif
                                            @if ($booking->after_photo_path)
                                                <div class="col-6">
                                                    <div class="small fw-semibold mb-1">Foto Sesudah</div>
                                                    <a href="{{ asset('storage/' . $booking->after_photo_path) }}" target="_blank" rel="noopener">
                                                        <img src="{{ asset('storage/' . $booking->after_photo_path) }}" alt="Foto sesudah pengerjaan" class="img-fluid rounded border">
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @elseif ($isCancelled)
                                <div class="alert alert-danger border-0 mb-0">
                                    Pesanan ini sudah dibatalkan sehingga tidak dapat diproses pelunasannya.
                                </div>
                            @elseif (! $canSettle)
                                <div class="alert bg-acku-soft border-0 mb-0">
                                    Form penyelesaian aktif setelah di tab <strong>1. Kelola Pesanan</strong>:
                                    <ul class="mb-0 mt-1">
                                        @unless ($statusOk)<li>jadwal dikonfirmasi (status Dikonfirmasi atau Teknisi Menuju Lokasi)</li>@endunless
                                        @unless ($booking->technician_id)<li>teknisi ditugaskan dan perubahan disimpan</li>@endunless
                                    </ul>
                                </div>
                            @else
                                @if ($errors->has('settle'))
                                    <div class="alert alert-danger" role="alert">{{ $errors->first('settle') }}</div>
                                @endif
                                @if ($errors->has('price_confirmed') || $errors->has('cash_confirmed'))
                                    <div class="alert alert-danger" role="alert">
                                        {{ $errors->first('price_confirmed') ?: $errors->first('cash_confirmed') }}
                                    </div>
                                @endif

                                <form id="settle-form" method="POST" action="{{ route('admin.bookings.settle', $booking) }}" enctype="multipart/form-data">
                                    @csrf

                                    <div class="mb-3">
                                        <label for="service_price" class="form-label">Harga jasa (total semua unit)</label>
                                        <div class="input-group has-validation">
                                            <span class="input-group-text">Rp</span>
                                            <input type="text" id="service_price" name="service_price" inputmode="numeric"
                                                   placeholder="Contoh: 75.000"
                                                   value="{{ old('service_price', $booking->estimated_price !== null ? number_format($booking->estimated_price, 0, ',', '.') : '') }}"
                                                   class="form-control @error('service_price') is-invalid @enderror" required>
                                            <div class="invalid-feedback">{{ $errors->first('service_price') }}</div>
                                        </div>
                                        <div class="form-text">
                                            @if ($booking->estimated_price !== null)
                                                Terisi dari estimasi awal. Bisa ketik angka biasa, titik (75.000), atau koma (75,000).
                                            @else
                                                Layanan ini harga menyesuaikan, isi sesuai kesepakatan.
                                            @endif
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Biaya tambahan (opsional)</label>
                                        <div id="extras-list">
                                            @foreach ($extraRows as $i => $row)
                                                <div class="row g-2 mb-2 extra-row">
                                                    <div class="col-12 col-sm-6">
                                                        <input type="text" name="extras[{{ $i }}][name]" maxlength="100"
                                                               placeholder="Nama biaya, mis. Freon" value="{{ $row['name'] ?? '' }}"
                                                               class="form-control extra-name @if ($errors->has("extras.$i.name")) is-invalid @endif">
                                                        <div class="invalid-feedback">{{ $errors->first("extras.$i.name") }}</div>
                                                    </div>
                                                    <div class="col-8 col-sm-4">
                                                        <input type="text" name="extras[{{ $i }}][amount]" inputmode="numeric"
                                                               placeholder="mis. 30.000" value="{{ $row['amount'] ?? '' }}"
                                                               class="form-control extra-amount @if ($errors->has("extras.$i.amount")) is-invalid @endif">
                                                        <div class="invalid-feedback">{{ $errors->first("extras.$i.amount") }}</div>
                                                    </div>
                                                    <div class="col-4 col-sm-2 d-grid">
                                                        <button type="button" class="btn btn-outline-danger btn-remove-extra" aria-label="Hapus biaya tambahan">Hapus</button>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                        <div class="form-text mb-2">Nominal bisa ditulis dengan titik (<code>30.000</code>), koma (<code>30,000</code>), atau tanpa pemisah (<code>30000</code>).</div>
                                        @if ($errors->has('extras'))
                                            <div class="text-danger small">{{ $errors->first('extras') }}</div>
                                        @endif
                                        <button type="button" id="add-extra" class="btn btn-outline-primary btn-sm rounded-pill px-3">+ Tambah biaya</button>
                                    </div>

                                    <div class="mb-3">
                                        <label for="discount_percent" class="form-label">Diskon dalam persen (opsional)</label>
                                        <div class="input-group has-validation">
                                            <input type="number" id="discount_percent" name="discount_percent" min="0" max="100" step="1" inputmode="numeric"
                                                   placeholder="0" value="{{ old('discount_percent') }}"
                                                   class="form-control @error('discount_percent') is-invalid @enderror">
                                            <span class="input-group-text">%</span>
                                            <div class="invalid-feedback">{{ $errors->first('discount_percent') }}</div>
                                        </div>
                                        <div id="discount-preview" class="form-text">Kosongkan jika tidak ada diskon (0–100%).</div>
                                    </div>

                                    <div class="bg-acku-soft rounded-3 p-3 mb-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-semibold">Total final</span>
                                            <span id="total-final" class="fw-bold fs-4">Rp.0,-</span>
                                        </div>
                                        <div id="total-warning" class="text-danger small d-none">Diskon maksimal 100% dari total biaya.</div>
                                        <div class="small text-secondary">Angka ini hanya tampilan. Server menghitung ulang saat disimpan.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="completion_notes" class="form-label">Catatan penyelesaian (opsional)</label>
                                        <textarea id="completion_notes" name="completion_notes" rows="2" maxlength="1000"
                                                  class="form-control @error('completion_notes') is-invalid @enderror">{{ old('completion_notes') }}</textarea>
                                        <div class="invalid-feedback">{{ $errors->first('completion_notes') }}</div>
                                    </div>

                                    <div class="row g-2 mb-3">
                                        <div class="col-12 col-sm-6">
                                            <label for="before_photo" class="form-label">Foto Sebelum (opsional)</label>
                                            <input type="file" id="before_photo" name="before_photo" accept="image/jpeg,image/png,image/webp"
                                                   class="form-control form-control-sm @error('before_photo') is-invalid @enderror">
                                            <div class="invalid-feedback">{{ $errors->first('before_photo') }}</div>
                                        </div>
                                        <div class="col-12 col-sm-6">
                                            <label for="after_photo" class="form-label">Foto Sesudah (opsional)</label>
                                            <input type="file" id="after_photo" name="after_photo" accept="image/jpeg,image/png,image/webp"
                                                   class="form-control form-control-sm @error('after_photo') is-invalid @enderror">
                                            <div class="invalid-feedback">{{ $errors->first('after_photo') }}</div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-text">Dokumentasi kondisi AC sebelum &amp; sesudah pengerjaan untuk bukti garansi (maks. 4 MB/foto).</div>
                                        </div>
                                    </div>

                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="price_confirmed" name="price_confirmed" value="1" required
                                               @checked(old('price_confirmed'))>
                                        <label class="form-check-label" for="price_confirmed">
                                            Harga final sudah dikonfirmasi ke pelanggan &amp; teknisi sudah mengonfirmasi pembayaran tunai dari pelanggan.
                                        </label>
                                    </div>

                                    <input type="hidden" name="cash_confirmed" id="cash_confirmed" value="">

                                    <button type="button" id="btn-open-confirm" class="btn btn-success w-100 rounded-pill">
                                        <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Tandai Lunas &amp; Terbitkan Receipt
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('admin.bookings._whatsapp', ['booking' => $booking])
@if ($canSettle)

    {{-- Template baris biaya tambahan --}}
    <template id="extra-template">
        <div class="row g-2 mb-2 extra-row">
            <div class="col-12 col-sm-6">
                <input type="text" name="extras[__INDEX__][name]" maxlength="100" placeholder="Nama biaya, mis. Freon"
                       class="form-control extra-name">
            </div>
            <div class="col-8 col-sm-4">
                <input type="text" name="extras[__INDEX__][amount]" inputmode="numeric" placeholder="mis. 30.000"
                       class="form-control extra-amount">
            </div>
            <div class="col-4 col-sm-2 d-grid">
                <button type="button" class="btn btn-outline-danger btn-remove-extra" aria-label="Hapus biaya tambahan">Hapus</button>
            </div>
        </div>
    </template>

    {{-- Dialog konfirmasi --}}
    <div class="modal fade" id="confirmPayModal" tabindex="-1" aria-labelledby="confirmPayLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="confirmPayLabel">Konfirmasi Pelunasan</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Pastikan teknisi sudah mengonfirmasi pembayaran tunai dari pelanggan. Receipt akan dibuat dan siap dikirim ke WhatsApp pelanggan.</p>
                    <p class="mb-0">Total final: <strong id="modal-total">-</strong></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="button" id="btn-confirm-pay" class="btn btn-success rounded-pill px-4">Ya, Tandai Lunas</button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('js/admin-settle.js') }}"></script>
    @endpush
@endif
@endsection