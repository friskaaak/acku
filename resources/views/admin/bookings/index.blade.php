@extends('admin.layouts.admin')

@section('title', 'Daftar Pesanan')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1">Daftar Pesanan</h1>
            <p class="text-secondary small mb-0">Kelola seluruh pesanan masuk, tugaskan teknisi, perbarui status, dan proses pelunasan.</p>
        </div>
    </div>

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

    <div class="card border-0 shadow-sm">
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