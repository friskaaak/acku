@extends('admin.layouts.admin')

@section('title', 'Moderasi Ulasan Pelanggan')

@section('content')
<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1">Ulasan &amp; Rating Pelanggan</h1>
            <p class="small text-secondary mb-0">Kelola ulasan pelanggan yang tampil secara acak di bagian Kata Pelanggan beranda.</p>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="small text-secondary">Rata-rata Rating</div>
                <div class="h4 fw-bold text-warning mb-0"><i class="bi bi-star-fill me-1"></i>{{ $stats['average'] > 0 ? $stats['average'] . ' / 5' : '-' }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="small text-secondary">Total Ulasan</div>
                <div class="h4 fw-bold mb-0">{{ $stats['total'] }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="small text-secondary">Tampil di Beranda</div>
                <div class="h4 fw-bold text-success mb-0">{{ $stats['visible'] }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="small text-secondary">Disembunyikan</div>
                <div class="h4 fw-bold text-secondary mb-0">{{ $stats['hidden'] }}</div>
            </div></div>
        </div>
    </div>

    <div class="btn-group mb-3" role="group">
        <a href="{{ route('admin.reviews.index') }}" class="btn btn-sm {{ $filter === '' ? 'btn-primary' : 'btn-outline-primary' }}">Semua</a>
        <a href="{{ route('admin.reviews.index', ['filter' => 'visible']) }}" class="btn btn-sm {{ $filter === 'visible' ? 'btn-primary' : 'btn-outline-primary' }}">Tampil</a>
        <a href="{{ route('admin.reviews.index', ['filter' => 'hidden']) }}" class="btn btn-sm {{ $filter === 'hidden' ? 'btn-primary' : 'btn-outline-primary' }}">Disembunyikan</a>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Pelanggan &amp; Kode</th>
                        <th>Layanan</th>
                        <th>Rating</th>
                        <th>Ulasan</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reviews as $r)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $r->customer_name }}</div>
                                @if ($r->booking)
                                    <a href="{{ route('admin.bookings.show', $r->booking) }}" class="small text-decoration-none">{{ $r->booking->code }}</a>
                                @endif
                            </td>
                            <td class="small">{{ $r->service?->name ?? '-' }}</td>
                            <td class="text-warning text-nowrap">
                                @for ($i = 1; $i <= 5; $i++)
                                    <i class="bi {{ $i <= $r->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                                @endfor
                            </td>
                            <td class="small">{{ $r->comment }}</td>
                            <td>
                                @if ($r->is_visible)
                                    <span class="badge text-bg-success">Tampil</span>
                                @else
                                    <span class="badge text-bg-secondary">Disembunyikan</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <form method="POST" action="{{ route('admin.reviews.toggle', $r) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                        {{ $r->is_visible ? 'Sembunyikan' : 'Tampilkan' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.reviews.destroy', $r) }}" class="d-inline"
                                      onsubmit="return confirm('Hapus permanen ulasan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-4">Belum ada ulasan pelanggan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $reviews->links('pagination::bootstrap-5') }}</div>
</div>
@endsection