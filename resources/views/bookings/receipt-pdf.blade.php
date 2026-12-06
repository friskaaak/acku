@php
    $pk = rtrim(rtrim((string) $booking->ac_capacity, '0'), '.');
    $phoneLocal = '0' . substr($booking->customer_phone, 2);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Pemesanan {{ $booking->code }}</title>
    <style>
        @page { margin: 32px 36px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #212529; }
        .center { text-align: center; }
        .right { text-align: right; }
        .logo { font-size: 26px; font-weight: bold; letter-spacing: 4px; }
        .tagline { color: #6c757d; font-size: 10px; margin-top: 2px; }
        .accent { border-top: 3px solid #90caf9; margin: 12px 0 14px; }
        .badge { display: inline-block; border: 2px solid #1976d2; color: #1976d2; font-weight: bold; padding: 4px 18px; font-size: 12px; }
        .code-box { margin: 14px 0 6px; padding: 10px; background: #f4f8fd; border: 1px dashed #90caf9; }
        .code-label { font-size: 9px; color: #6c757d; text-transform: uppercase; letter-spacing: 1px; }
        .code-value { font-size: 20px; font-weight: bold; letter-spacing: 2px; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; }
        .meta td { padding: 4px 0; vertical-align: top; }
        .meta td.k { width: 34%; color: #6c757d; }
        .summary { margin-top: 14px; border-top: 1px solid #999; border-bottom: 2px solid #212529; }
        .summary td { padding: 8px 0; font-weight: bold; font-size: 13px; }
        .foot { margin-top: 14px; }
        .small { font-size: 9px; color: #6c757d; }
    </style>
</head>
<body>

    <div class="center">
        <div class="logo">ACKU</div>
        <div class="tagline">{{ config('acku.tagline') }}</div>
        <div class="accent"></div>
        <div class="badge">BUKTI PEMESANAN</div>

        <div class="code-box">
            <div class="code-label">Kode Pesanan (Simpan untuk Cek Status)</div>
            <div class="code-value">{{ $booking->code }}</div>
        </div>
    </div>

    <table class="meta" style="margin-top: 12px;">
        <tr><td class="k">Waktu pemesanan</td><td>{{ $booking->created_at->locale('id')->translatedFormat('j F Y, H.i') }} WIB</td></tr>
        <tr><td class="k">Nama pelanggan</td><td>{{ $booking->customer_name }}</td></tr>
        <tr><td class="k">No. WhatsApp</td><td>{{ $phoneLocal }}</td></tr>
        <tr><td class="k">Layanan</td><td>{{ $booking->service->name }}</td></tr>
        <tr><td class="k">Unit &amp; jenis AC</td><td>{{ $booking->quantity }} unit, AC {{ $booking->ac_type }} {{ $pk }} PK</td></tr>
        <tr><td class="k">Jadwal kunjungan</td><td>{{ $booking->visit_date->locale('id')->translatedFormat('l, j F Y') }}, {{ $booking->visit_time }} WIB</td></tr>
        <tr><td class="k">Area layanan</td><td>{{ $booking->serviceArea->name }}</td></tr>
        <tr><td class="k">Alamat</td><td>{{ $booking->address }}</td></tr>
        @if ($booking->complaint)
            <tr><td class="k">Catatan / keluhan</td><td>{{ $booking->complaint }}</td></tr>
        @endif
    </table>

    <table class="summary">
        <tr>
            <td>Estimasi biaya layanan</td>
            <td class="right">{{ $booking->estimated_price !== null ? \App\Support\Rupiah::format($booking->estimated_price) : 'Harga menyesuaikan' }}</td>
        </tr>
    </table>

    <table class="meta foot">
        <tr><td class="k">Status pembayaran</td><td>Belum Lunas — Tunai (COD) ke teknisi setelah pekerjaan selesai</td></tr>
        <tr><td class="k">Catatan harga</td><td>Harga final dikonfirmasi sebelum teknisi datang. Receipt resmi terbit setelah pelunasan.</td></tr>
        <tr><td class="k">Cek status online</td><td>{{ route('tracking.form') }} (gunakan kode pesanan &amp; nomor WhatsApp)</td></tr>
        <tr><td class="k">Kontak ACKU</td><td>WhatsApp {{ config('acku.whatsapp.number') }}{{ config('acku.whatsapp.is_sample') ? ' (contoh kontak)' : '' }}</td></tr>
    </table>

    <p class="center small" style="margin-top: 22px;">Simpan bukti pemesanan ini agar kode pesanan mudah diingat.</p>

</body>
</html>