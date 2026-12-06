@php
    $pk = rtrim(rtrim((string) $receipt->ac_capacity, '0'), '.');
    $phoneLocal = '0' . substr($receipt->customer_phone, 2);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $receipt->receipt_number }}</title>
    <style>
        @page { margin: 32px 36px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #212529; }
        .center { text-align: center; }
        .right { text-align: right; }
        .logo { font-size: 26px; font-weight: bold; letter-spacing: 4px; }
        .tagline { color: #6c757d; font-size: 10px; margin-top: 2px; }
        .accent { border-top: 3px solid #90caf9; margin: 12px 0 14px; }
        .badge { display: inline-block; border: 2px solid #2e9e5b; color: #2e9e5b; font-weight: bold; padding: 4px 22px; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; }
        .meta td { padding: 3px 0; vertical-align: top; }
        .meta td.k { width: 32%; color: #6c757d; }
        .items { margin-top: 14px; }
        .items th { text-align: left; border-bottom: 1px solid #999; padding: 6px 0; }
        .items td { padding: 6px 0; border-bottom: 1px solid #e5e5e5; vertical-align: top; }
        .items .sub { color: #6c757d; font-size: 9px; }
        .total td { font-weight: bold; font-size: 14px; padding-top: 10px; border-top: 2px solid #212529; }
        .foot { margin-top: 16px; }
        .small { font-size: 9px; color: #6c757d; }
    </style>
</head>
<body>

    <div class="center">
        <div class="logo">ACKU</div>
        <div class="tagline">{{ config('acku.tagline') }}</div>
        <div class="accent"></div>
        <div class="badge">LUNAS</div>
    </div>

    <table class="meta" style="margin-top: 16px;">
        <tr><td class="k">Kode pesanan</td><td>{{ $receipt->booking->code }}</td></tr>
        <tr><td class="k">Nomor receipt</td><td>{{ $receipt->receipt_number }}</td></tr>
        <tr><td class="k">Tanggal pembayaran</td><td>{{ $receipt->paid_at->locale('id')->translatedFormat('j F Y, H.i') }} WIB</td></tr>
        <tr><td class="k">Nama pelanggan</td><td>{{ $receipt->customer_name }}</td></tr>
        <tr><td class="k">No. WhatsApp</td><td>{{ $phoneLocal }}</td></tr>
        <tr><td class="k">Alamat</td><td>{{ $receipt->address }}</td></tr>
        <tr><td class="k">Teknisi</td><td>{{ $receipt->technician_name ?? '-' }}</td></tr>
        <tr><td class="k">Unit</td><td>{{ $receipt->quantity }} unit, AC {{ $receipt->ac_type }} {{ $pk }} PK</td></tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Rincian</th>
                <th class="right">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($receipt->items as $item)
                <tr>
                    <td>
                        {{ $item->label }}
                        @if ($item->type === 'extra')
                            <div class="sub">Biaya tambahan</div>
                        @endif
                    </td>
                    <td class="right">{{ $item->type === 'discount' ? '-' : '' }}{{ \App\Support\Rupiah::format($item->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total">
                <td>Total final</td>
                <td class="right">{{ \App\Support\Rupiah::format($receipt->grand_total) }}</td>
            </tr>
        </tfoot>
    </table>

    <table class="meta foot">
        <tr><td class="k">Metode pembayaran</td><td>{{ $receipt->payment_method }}</td></tr>
        <tr><td class="k">Diterima oleh</td><td>{{ $receipt->technician_name ?? '-' }}</td></tr>
        @if ($receipt->warranty_days > 0)
            <tr>
                <td class="k">Garansi</td>
                <td>
                    Garansi pengerjaan {{ $receipt->warranty_days }} hari
                    @if ($receipt->warranty_terms)
                        <div class="small">{{ $receipt->warranty_terms }}</div>
                    @endif
                </td>
            </tr>
        @endif
        <tr>
            <td class="k">Kontak ACKU</td>
            <td>
                WhatsApp {{ config('acku.whatsapp.number') }}{{ config('acku.whatsapp.is_sample') ? ' (contoh kontak)' : '' }}
                @if (config('acku.operating_hours'))
                    <div class="small">Jam operasional: {{ config('acku.operating_hours') }}</div>
                @endif
            </td>
        </tr>
    </table>

    <p class="center small" style="margin-top: 22px;">Terima kasih sudah memakai layanan ACKU.</p>

</body>
</html>