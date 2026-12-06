@inject('wa', 'App\Services\WhatsAppMessageService')
@php
    $paidWithReceipt = $booking->isPaid() && $booking->receipt;
    $logs = $booking->whatsappLogs()->latest('id')->limit(10)->get();
    $sentTypes = $logs->pluck('type')->unique();
    $logUrl = route('admin.bookings.whatsapp.log', $booking);

    $typeLabels = ['konfirmasi' => 'Konfirmasi pesanan', 'receipt' => 'Receipt'];
    $methodLabels = ['link' => 'Tautan chat', 'api' => 'API'];
@endphp

<div class="container pb-4 no-print">
    <div class="card">
        <div class="card-body">
            <h2 class="h5 mb-2">WhatsApp ke Pelanggan</h2>
            <p class="small text-secondary mb-3">
                Tombol di bawah membuka chat WhatsApp dengan pesan yang sudah terisi. Kamu tetap perlu menekan kirim di WhatsApp.
                Sistem hanya mencatat bahwa chat <strong>dibuka</strong>, bukan bahwa pesan sudah terkirim.
            </p>

            <div class="d-grid d-md-flex gap-2 mb-2">
                @unless ($paidWithReceipt)
                    <a class="btn btn-primary rounded-pill px-4" target="_blank" rel="noopener noreferrer"
                       href="{{ \App\Support\WhatsApp::link($wa->confirmation($booking), $booking->customer_phone) }}"
                       data-wa-log-url="{{ $logUrl }}" data-wa-type="konfirmasi">
                        <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>{{ $sentTypes->contains('konfirmasi') ? 'Kirim Ulang Konfirmasi' : 'Kirim Konfirmasi' }} via WhatsApp
                    </a>
                @endunless

                @if ($paidWithReceipt)
                    <a class="btn btn-primary rounded-pill px-4" target="_blank" rel="noopener noreferrer"
                       href="{{ \App\Support\WhatsApp::link($wa->receipt($booking->receipt), $booking->customer_phone) }}"
                       data-wa-log-url="{{ $logUrl }}" data-wa-type="receipt">
                        <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>{{ $sentTypes->contains('receipt') ? 'Kirim Ulang Receipt' : 'Kirim Receipt' }} via WhatsApp
                    </a>
                @endif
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
                                            @if ($log->error_message)<div class="small text-danger">{{ $log->error_message }}</div>@endif
                                            <div class="small">Gunakan tombol kirim ulang di atas.</div>
                                        @else
                                            <span class="badge text-bg-secondary">Chat dibuka</span>
                                            <div class="small text-secondary">Belum tentu terkirim</div>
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