@inject('wa', 'App\Services\WhatsAppMessageService')
@extends('admin.layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1">Dashboard Operasional ACKU</h1>
            <p class="text-secondary small mb-0">Ringkasan performa harian, jadwal lapangan hari ini, dan akses cepat pengelolaan.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.bookings.index') }}" class="btn btn-primary btn-sm rounded-pill px-3">
                <i class="bi bi-calendar2-check me-1"></i>Kelola Daftar Pesanan
            </a>
            <a href="{{ route('admin.master.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="bi bi-database-gear me-1"></i>Master Data
            </a>
        </div>
    </div>

    {{-- Kartu Statistik Utama --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-secondary fw-medium">Menunggu Konfirmasi</span>
                        <span class="badge text-bg-warning-subtle text-warning-emphasis rounded-pill">Antrean</span>
                    </div>
                    <div class="h3 fw-bold mb-1">{{ $stats['pending_count'] }}</div>
                    <div class="small text-secondary">{{ $stats['in_progress_count'] }} pesanan sedang dikerjakan</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-secondary fw-medium">Jadwal Hari Ini</span>
                        <span class="badge text-bg-info-subtle text-info-emphasis rounded-pill">Lapangan</span>
                    </div>
                    <div class="h3 fw-bold mb-1">{{ $stats['today_visits'] }}</div>
                    <div class="small text-secondary">Kunjungan aktif tanggal ini</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-secondary fw-medium">Pemasukan Hari Ini</span>
                        <span class="badge text-bg-success-subtle text-success-emphasis rounded-pill">Tunai</span>
                    </div>
                    <div class="h4 fw-bold text-success mb-1">{{ \App\Support\Rupiah::format($stats['today_revenue']) }}</div>
                    <div class="small text-secondary">Pembayaran terkonfirmasi hari ini</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-secondary fw-medium">Omzet Bulan Ini</span>
                        <span class="badge text-bg-primary-subtle text-primary-emphasis rounded-pill">{{ $stats['month_paid_count'] }} Lunas</span>
                    </div>
                    <div class="h4 fw-bold text-primary mb-1">{{ \App\Support\Rupiah::format($stats['month_revenue']) }}</div>
                    <div class="small text-secondary">Periode {{ now()->locale('id')->translatedFormat('F Y') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Jadwal Kunjungan Hari Ini --}}
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="h6 fw-bold mb-0">
                            <i class="bi bi-clock-history text-primary me-1"></i>
                            Jadwal Kunjungan Hari Ini
                        </h2>
                        <div class="small text-secondary">Pengingat 1-klik WhatsApp untuk pelanggan &amp; teknisi</div>
                    </div>
                    <span class="badge text-bg-light border text-dark">{{ $todayBookings->count() }} Jadwal</span>
                </div>
                <div class="card-body">
                    @if ($todayBookings->isEmpty())
                        <div class="text-center py-5 text-secondary">
                            <i class="bi bi-calendar-x fs-2 d-block mb-2 opacity-50"></i>
                            <div class="fw-medium">Belum ada jadwal kunjungan aktif untuk hari ini.</div>
                            <div class="small mt-1">Lihat semua riwayat &amp; status pesanan di menu <a href="{{ route('admin.bookings.index') }}">Pesanan</a>.</div>
                        </div>
                    @else
                        <div id="wa-log-status" class="small mb-2" role="status"></div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Jam</th>
                                        <th>Pesanan</th>
                                        <th>Teknisi</th>
                                        <th>Status</th>
                                        <th class="text-end">Aksi WA</th>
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
                                                <div class="small text-secondary">{{ $tb->customer_name }} &bull; {{ $tb->service->name }} ({{ $tb->quantity }})</div>
                                            </td>
                                            <td class="small">{{ $tb->technician?->name ?? 'Belum ditugaskan' }}</td>
                                            <td><span class="badge {{ $tb->status->badgeClass() }}">{{ $tb->status->label() }}</span></td>
                                            <td class="text-end text-nowrap">
                                                <a class="btn btn-sm {{ $remindedCust ? 'btn-outline-secondary' : 'btn-outline-primary' }} rounded-pill px-2.5"
                                                   target="_blank" rel="noopener noreferrer"
                                                   href="{{ \App\Support\WhatsApp::link($wa->customerReminder($tb), $tb->customer_phone) }}"
                                                   data-wa-log-url="{{ $logUrl }}" data-wa-type="pengingat_pelanggan">
                                                    <i class="bi bi-whatsapp"></i> {{ $remindedCust ? 'Diingatkan' : 'Pelanggan' }}
                                                </a>

                                                @if ($tb->technician && $tb->technician->phone)
                                                    <a class="btn btn-sm {{ $remindedTech ? 'btn-outline-secondary' : 'btn-primary' }} rounded-pill px-2.5 ms-1"
                                                       target="_blank" rel="noopener noreferrer"
                                                       href="{{ \App\Support\WhatsApp::link($wa->technicianAssignment($tb), $tb->technician->phone) }}"
                                                       data-wa-log-url="{{ $logUrl }}" data-wa-type="info_teknisi">
                                                        <i class="bi bi-person-check"></i> {{ $remindedTech ? 'Diinfokan' : 'Teknisi' }}
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Panel Samping: Kondisi Master Data & Aturan Operasional --}}
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-sliders text-primary me-1"></i>Kesiapan Sumber Daya</h2>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush small">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span>Teknisi Aktif</span>
                            <span class="fw-bold">{{ $summary['active_technicians'] }} / {{ $summary['total_technicians'] }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span>Layanan Tersedia</span>
                            <span class="fw-bold">{{ $summary['active_services'] }} layanan</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span>Area Jangkauan Aktif</span>
                            <span class="fw-bold">{{ $summary['active_areas'] }} area</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span>Ulasan Tampil di Beranda</span>
                            <span class="fw-bold">{{ $summary['visible_reviews'] }} ulasan</span>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-shield-check text-success me-1"></i>Alur Operasional Aktif</h2>
                </div>
                <div class="card-body small text-secondary">
                    <div class="mb-2"><strong class="text-dark">1. Penugasan Teknisi:</strong> Teknisi terkunci pada pesanan di hari yang sama selama belum <em>Selesai &amp; Lunas</em>, lalu otomatis bebas dipakai lagi setelah pembayaran dikonfirmasi.</div>
                    <div class="mb-2"><strong class="text-dark">2. Pengerjaan &amp; Pelunasan:</strong> Pelunasan &amp; penerbitan <em>receipt</em> hanya aktif saat status pesanan <strong>Sedang Dikerjakan</strong>.</div>
                    <div><strong class="text-dark">3. Pembatalan:</strong> Pesanan berstatus <em>Dibatalkan</em> otomatis mengembalikan kuota slot jam kunjungan.</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-whatsapp.js') }}"></script>
@endpush