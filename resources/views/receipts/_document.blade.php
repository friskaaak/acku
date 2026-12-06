@php
    $pk = rtrim(rtrim((string) $receipt->ac_capacity, '0'), '.');
    $phoneLocal = '0' . substr($receipt->customer_phone, 2);
@endphp

<div class="receipt-sheet card mx-auto">
    <div class="card-body p-4 p-md-5">

        <div class="text-center mb-4">
            <span class="acku-logo d-block">ACKU</span>
            <div class="text-secondary small">{{ config('acku.tagline') }}</div>
            <span class="badge text-bg-success fs-6 mt-3 px-4 py-2">LUNAS</span>
        </div>

        <dl class="row mb-4 detail-list">
            <dt class="col-5 col-md-4">Kode pesanan</dt><dd class="col-7 col-md-8">{{ $receipt->booking->code }}</dd>
            <dt class="col-5 col-md-4">Nomor receipt</dt><dd class="col-7 col-md-8">{{ $receipt->receipt_number }}</dd>
            <dt class="col-5 col-md-4">Tanggal pembayaran</dt>
            <dd class="col-7 col-md-8">{{ $receipt->paid_at->locale('id')->translatedFormat('j F Y, H.i') }} WIB</dd>
            <dt class="col-5 col-md-4">Nama pelanggan</dt><dd class="col-7 col-md-8">{{ $receipt->customer_name }}</dd>
            <dt class="col-5 col-md-4">No. WhatsApp</dt><dd class="col-7 col-md-8">{{ $phoneLocal }}</dd>
            <dt class="col-5 col-md-4">Alamat</dt><dd class="col-7 col-md-8">{{ $receipt->address }}</dd>
            <dt class="col-5 col-md-4">Teknisi</dt><dd class="col-7 col-md-8">{{ $receipt->technician_name ?? '-' }}</dd>
            <dt class="col-5 col-md-4">Unit</dt>
            <dd class="col-7 col-md-8">{{ $receipt->quantity }} unit, AC {{ $receipt->ac_type }} {{ $pk }} PK</dd>
        </dl>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Rincian</th>
                        <th class="text-end">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($receipt->items as $item)
                        <tr>
                            <td>
                                {{ $item->label }}
                                @if ($item->type === 'extra')
                                    <div class="small text-secondary">Biaya tambahan</div>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                {{ $item->type === 'discount' ? '-' : '' }}{{ \App\Support\Rupiah::format($item->amount) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fw-bold fs-5">
                        <td>Total final</td>
                        <td class="text-end text-nowrap">{{ \App\Support\Rupiah::format($receipt->grand_total) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <hr class="my-4">
    @if ($receipt->booking && ($receipt->booking->before_photo_path || $receipt->booking->after_photo_path))
            <div class="mb-4">
                <div class="fw-semibold small text-uppercase text-secondary mb-2">Dokumentasi Pengerjaan</div>
                <div class="row g-3">
                    @if ($receipt->booking->before_photo_path && file_exists(public_path('storage/' . $receipt->booking->before_photo_path)))
                        <div class="col-6">
                            <div class="small text-secondary mb-1">Sebelum Pengerjaan</div>
                            <img src="{{ asset('storage/' . $receipt->booking->before_photo_path) }}" alt="Sebelum pengerjaan" class="img-fluid rounded border">
                        </div>
                    @endif
                    @if ($receipt->booking->after_photo_path && file_exists(public_path('storage/' . $receipt->booking->after_photo_path)))
                        <div class="col-6">
                            <div class="small text-secondary mb-1">Sesudah Pengerjaan</div>
                            <img src="{{ asset('storage/' . $receipt->booking->after_photo_path) }}" alt="Sesudah pengerjaan" class="img-fluid rounded border">
                        </div>
                    @endif
                </div>
            </div>
            <hr class="my-4">
        @endif

        <dl class="row mb-0 detail-list">
            <dt class="col-5 col-md-4">Metode pembayaran</dt><dd class="col-7 col-md-8">{{ $receipt->payment_method }}</dd>
            <dt class="col-5 col-md-4">Diterima oleh</dt><dd class="col-7 col-md-8">{{ $receipt->technician_name ?? '-' }}</dd>
            @if ($receipt->warranty_days > 0)
                <dt class="col-5 col-md-4">Garansi</dt>
                <dd class="col-7 col-md-8">
                    Garansi pengerjaan {{ $receipt->warranty_days }} hari
                    @if ($receipt->warranty_terms)
                        <div class="small text-secondary">{{ $receipt->warranty_terms }}</div>
                    @endif
                </dd>
            @endif
            <dt class="col-5 col-md-4">Kontak ACKU</dt>
            <dd class="col-7 col-md-8">
                WhatsApp {{ config('acku.whatsapp.number') }}{{ config('acku.whatsapp.is_sample') ? ' (contoh kontak)' : '' }}
                @if (config('acku.operating_hours'))
                    <div class="small text-secondary">Jam operasional: {{ config('acku.operating_hours') }}</div>
                @endif
            </dd>
        </dl>

        <p class="text-center text-secondary small mt-4 mb-0">Terima kasih sudah memakai layanan ACKU.</p>
    </div>
</div>