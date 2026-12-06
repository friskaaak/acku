@inject('wa', 'App\Services\WhatsAppMessageService')
@php
    $paidWithReceipt = $booking->isPaid() && $booking->receipt;
    $isCancelled = $booking->status === \App\Enums\BookingStatus::Dibatalkan;
    $logs = $booking->whatsappLogs()->latest('id')->limit(12)->get();
    $sentTypes = $logs->pluck('type')->unique();
    $logUrl = route('admin.bookings.whatsapp.log', $booking);

    $typeLabels = [
        'konfirmasi' => 'Konfirmasi pesanan (Pelanggan)',
        'pengingat_pelanggan' => 'Pengingat jadwal (Pelanggan)',
        'info_teknisi' => 'Info tugas & pengingat (Teknisi)',
        'receipt' => 'Receipt pelunasan (Pelanggan)',
    ];
    $methodLabels = ['link' => 'Tautan chat', 'api' => 'API'];
@endphp

<div class="container pb-4 no-print">
    <div class="card">
        <div class="card-body">
            <h2 class="h5 mb-2">Komunikasi &amp; Pengingat WhatsApp</h2>
            <p class="small text-secondary mb-3">
                Tombol di bawah membuka WhatsApp (<code>wa.me</code>) dengan pesan otomatis yang siap dikirim. Sistem mencatat waktu ketika tombol dibuka.
            </p>

            <div class="row g-3 mb-3">
                {{-- Pelanggan --}}
                <div class="col-12 col-md-7">
                    <div class="border rounded-3 p-3 h-100">
                        <div class="fw-semibold small text-uppercase text-secondary mb-2">Ke Pelanggan ({{ $booking->customer_name }})</div>
                        <div class="d-flex flex-wrap gap-2">
                            @if ($paidWithReceipt)
                                <a class="btn btn-primary rounded-pill px-4" target="_blank" rel="noopener noreferrer"
                                   href="{{ \App\Support\WhatsApp::link($wa->receipt($booking->receipt), $booking->customer_phone) }}"
                                   data-wa-log-url="{{ $logUrl }}" data-wa-type="receipt">
                                    <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>{{ $sentTypes->contains('receipt') ? 'Kirim Ulang Receipt' : 'Kirim Receipt' }}
                                </a>
                            @elseif (! $isCancelled)
                                <a class="btn btn-primary rounded-pill px-3" target="_blank" rel="noopener noreferrer"
                                   href="{{ \App\Support\WhatsApp::link($wa->confirmation($booking), $booking->customer_phone) }}"
                                   data-wa-log-url="{{ $logUrl }}" data-wa-type="konfirmasi">
                                    <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>{{ $sentTypes->contains('konfirmasi') ? 'Kirim Ulang Konfirmasi' : 'Kirim Konfirmasi' }}
                                </a>

                                <a class="btn btn-outline-primary rounded-pill px-3" target="_blank" rel="noopener noreferrer"
                                   href="{{ \App\Support\WhatsApp::link($wa->customerReminder($booking), $booking->customer_phone) }}"
                                   data-wa-log-url="{{ $logUrl }}" data-wa-type="pengingat_pelanggan">
                                    <i class="bi bi-bell me-1" aria-hidden="true"></i>{{ $sentTypes->contains('pengingat_pelanggan') ? 'Ingatkan Ulang Pelanggan' : 'Ingatkan Jadwal Pelanggan' }}
                                </a>
                            @else
                                <span class="small text-secondary">Pesanan dibatalkan.</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Teknisi --}}
                <div class="col-12 col-md-5">
                    <div class="border rounded-3 p-3 h-100">
                        <div class="fw-semibold small text-uppercase text-secondary mb-2">
                            Ke Teknisi {{ $booking->technician ? '(' . $booking->technician->name . ')' : '' }}
                        </div>
                        @if ($isCancelled)
                            <span class="small text-secondary">Pesanan dibatalkan.</span>
                        @elseif ($booking->technician && $booking->technician->phone)
                            <a class="btn btn-success rounded-pill px-3" target="_blank" rel="noopener noreferrer"
                               href="{{ \App\Support\WhatsApp::link($wa->technicianAssignment($booking), $booking->technician->phone) }}"
                               data-wa-log-url="{{ $logUrl }}" data-wa-type="info_teknisi">
                                <i class="bi bi-person-badge me-1" aria-hidden="true"></i>{{ $sentTypes->contains('info_teknisi') ? 'Kirim Ulang Info Teknisi' : 'Kirim Tugas & Pengingat Teknisi' }}
                            </a>
                        @else
                            <div class="small text-secondary">Tugaskan teknisi terlebih dahulu di panel <strong>1. Kelola Pesanan</strong> agar tombol pengingat teknisi aktif.</div>
                        @endif
                    </div>
                </div>
            </div>

            <div id="wa-log-status" class="small mb-3" role="status"></div>

            <h3 class="h6">Catatan pengiriman</h3>
            @if ($logs->isEmpty())
                <p class="small text-secondary mb-0">Belum ada catatan.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Waktu</th><th>Jenis</th><th>Metode</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="text-nowrap">{{ $log->created_at->locale('id')->translatedFormat('j M Y, H.i') }}</td>
                                    <td>{{ $typeLabels[$log->type] ?? $log->type }}</td>
                                    <td>{{ $methodLabels[$log->method] ?? $log->method }}</td>
                                    <td>
                                        @if ($log->status === 'terkirim')
                                            <span class="badge text-bg-success">Terkirim</span>
                                        @elseif ($log->status === 'gagal')
                                            <span class="badge text-bg-danger">Gagal</span>
                                        @else
                                            <span class="badge text-bg-secondary">Chat dibuka</span>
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

@push('scripts')
    <script src="{{ asset('js/admin-whatsapp.js') }}"></script>
@endpush