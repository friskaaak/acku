@inject('wa', 'App\Services\WhatsAppMessageService')
@extends('admin.layouts.admin')

@section('title', 'Daftar Pesanan')

@section('content')
<div class="container py-4">
    <h1 class="h3 mb-3">Dashboard &amp; Pesanan</h1>

    {{-- Kartu Statistik Ringkas --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="small text-secondary mb-1">Menunggu Konfirmasi</div>
                    <div class="h4 fw-bold mb-0">{{ $stats['pending_count'] }} <span class="fs-6 fw-normal text-secondary">pesanan</span></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="small text-secondary mb-1">Jadwal Hari Ini</div>
                    <div class="h4 fw-bold mb-0">{{ $stats['today_visits'] }} <span class="fs-6 fw-normal text-secondary">kunjungan</span></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="small text-secondary mb-1">Pemasukan Hari Ini</div>
                    <div class="h5 fw-bold text-success mb-0">{{ \App\Support\Rupiah::format($stats['today_revenue']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="small text-secondary mb-1">Omzet Bulan Ini ({{ $stats['month_paid_count'] }} lunas)</div>
                    <div class="h5 fw-bold text-primary mb-0">{{ \App\Support\Rupiah::format($stats['month_revenue']) }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Pengingat Jadwal Hari Ini (Pelanggan & Teknisi 1-Klik WA) --}}
    @if ($todayBookings->isNotEmpty())
        <div class="card border-primary mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h6 mb-0">
                        <i class="bi bi-bell-fill text-primary me-1" aria-hidden="true"></i>
                        Jadwal Kunjungan Hari Ini ({{ $todayBookings->count() }} pesanan aktif)
                    </h2>
                    <span class="small text-secondary">Pengingat 1-klik WhatsApp</span>
                </div>
                <div id="wa-log-status" class="small mb-2" role="status"></div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Jam</th>
                                <th>Kode &amp; Pelanggan</th>
                                <th>Layanan</th>
                                <th>Teknisi</th>
                                <th class="text-end">Aksi Pengingat WA</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($todayBookings as $tb)
                                @php
                                    $sentTypes = $tb->whatsappLogs->pluck('type');
                                    $remindedCust = $sentTypes->contains('pengingat_pelanggan');
                                    $remindedTech = $sentTypes->contains('info_teknisi');
                                    $logUrl = route('admin.bookings.whatsapp.log', $tb);
                                @endphp
                                <tr>
                                    <td class="fw-bold text-nowrap">{{ $tb->visit_time }}</td>
                                    <td>
                                        <a href="{{ route('admin.bookings.show', $tb) }}" class="fw-semibold text-decoration-none">{{ $tb->code }}</a>
                                        <div class="small text-secondary">{{ $tb->customer_name }}</div>
                                    </td>
                                    <td class="small">{{ $tb->service->name }} ({{ $tb->quantity }})</td>
                                    <td class="small">{{ $tb->technician?->name ?? 'Belum ditugaskan' }}</td>
                                    <td class="text-end text-nowrap">
                                        <a class="btn btn-sm {{ $remindedCust ? 'btn-outline-secondary' : 'btn-outline-primary' }} rounded-pill px-3"
                                           target="_blank" rel="noopener noreferrer"
                                           href="{{ \App\Support\WhatsApp::link($wa->customerReminder($tb), $tb->customer_phone) }}"
                                           data-wa-log-url="{{ $logUrl }}" data-wa-type="pengingat_pelanggan">
                                            <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>{{ $remindedCust ? 'Pelanggan Diingatkan' : 'Ingatkan Pelanggan' }}
                                        </a>

                                        @if ($tb->technician && $tb->technician->phone)
                                            <a class="btn btn-sm {{ $remindedTech ? 'btn-outline-secondary' : 'btn-primary' }} rounded-pill px-3 ms-1"
                                               target="_blank" rel="noopener noreferrer"
                                               href="{{ \App\Support\WhatsApp::link($wa->technicianAssignment($tb), $tb->technician->phone) }}"
                                               data-wa-log-url="{{ $logUrl }}" data-wa-type="info_teknisi">
                                                <i class="bi bi-person-check me-1" aria-hidden="true"></i>{{ $remindedTech ? 'Teknisi Diinfokan' : 'Info Teknisi' }}
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.bookings.index') }}" class="row g-2 mb-3">
        <div class="col-12 col-md-6">
            <label for="q" class="visually-hidden">Cari</label>
            <input type="search" id="q" name="q" value="{{ $q }}" class="form-control"
                   placeholder="Cari kode pesanan atau nomor WhatsApp">
        </div>
        <div class="col-8 col-md-4">
            <label for="status" class="visually-hidden">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">Semua status</option>
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-4 col-md-2 d-grid">
            <button type="submit" class="btn btn-primary">Cari</button>
        </div>
    </form>

    @if ($q !== '' || $status)
        <p class="small mb-2">
            Filter aktif.
            <a href="{{ route('admin.bookings.index') }}">Reset filter</a>
        </p>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Kode pesanan</th>
                        <th>Nama pelanggan</th>
                        <th>Layanan</th>
                        <th>Jadwal</th>
                        <th>Teknisi</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $b)
                        <tr>
                            <td class="fw-semibold text-nowrap">{{ $b->code }}</td>
                            <td>{{ $b->customer_name }}</td>
                            <td>{{ $b->service->name }} ({{ $b->quantity }})</td>
                            <td class="text-nowrap">{{ $b->visit_date->locale('id')->translatedFormat('j M Y') }}, {{ $b->visit_time }}</td>
                            <td>{{ $b->technician?->name ?? 'Belum ditugaskan' }}</td>
                            <td><span class="badge {{ $b->status->badgeClass() }}">{{ $b->status->label() }}</span></td>
                            <td class="text-end">
                                <a class="btn btn-outline-primary btn-sm rounded-pill px-3"
                                   href="{{ route('admin.bookings.show', $b) }}">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-4">Tidak ada pesanan yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($bookings->total() > 0)
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 mt-3">
            <span class="small text-secondary">
                Menampilkan {{ $bookings->firstItem() }}&ndash;{{ $bookings->lastItem() }} dari {{ $bookings->total() }} pesanan
            </span>
            {{ $bookings->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-whatsapp.js') }}"></script>
@endpush