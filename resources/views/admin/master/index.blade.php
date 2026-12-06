@extends('admin.layouts.admin')

@section('title', 'Master Data Layanan, Area & Teknisi')

@section('content')
<div class="container py-4">
    <h1 class="h3 mb-1">Master Data ACKU</h1>
    <p class="small text-secondary mb-3">Atur tarif layanan, wilayah jangkauan, dan daftar teknisi langsung dari panel admin.</p>

    <ul class="nav nav-pills gap-2 mb-4">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'layanan' ? 'active' : '' }}" href="{{ route('admin.master.index', ['tab' => 'layanan']) }}">
                Layanan &amp; Tarif ({{ $services->count() }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'area' ? 'active' : '' }}" href="{{ route('admin.master.index', ['tab' => 'area']) }}">
                Area Layanan ({{ $areas->count() }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'teknisi' ? 'active' : '' }}" href="{{ route('admin.master.index', ['tab' => 'teknisi']) }}">
                Teknisi ({{ $technicians->count() }})
            </a>
        </li>
    </ul>

    {{-- TAB 1: LAYANAN --}}
    @if ($tab === 'layanan')
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="h6 mb-3">Tambah Layanan Baru</h2>
                <form method="POST" action="{{ route('admin.master.services.store') }}" class="row g-2">
                    @csrf
                    <div class="col-12 col-md-3">
                        <input type="text" name="name" class="form-control" placeholder="Nama layanan" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <input type="text" name="description" class="form-control" placeholder="Deskripsi singkat" required>
                    </div>
                    <div class="col-6 col-md-2">
                        <input type="text" name="base_price" class="form-control" placeholder="Tarif (mis. 75.000)">
                    </div>
                    <div class="col-6 col-md-1">
                        <input type="number" name="sort_order" class="form-control" placeholder="Urut" min="1">
                    </div>
                    <div class="col-12 col-md-2 d-grid">
                        <button type="submit" class="btn btn-primary rounded-pill">Tambah</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Urut</th>
                            <th>Nama Layanan</th>
                            <th>Deskripsi</th>
                            <th>Harga Dasar (Rp)</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($services as $s)
                            <tr>
                                <form method="POST" action="{{ route('admin.master.services.update', $s) }}">
                                    @csrf
                                    @method('PUT')
                                    <td style="width: 80px;">
                                        <input type="number" name="sort_order" value="{{ $s->sort_order }}" class="form-control form-control-sm" min="1">
                                    </td>
                                    <td>
                                        <input type="text" name="name" value="{{ $s->name }}" class="form-control form-control-sm" required>
                                    </td>
                                    <td>
                                        <input type="text" name="description" value="{{ $s->description }}" class="form-control form-control-sm" required>
                                    </td>
                                    <td style="width: 150px;">
                                        <input type="text" name="base_price" value="{{ $s->base_price !== null ? number_format($s->base_price, 0, ',', '.') : '' }}"
                                               placeholder="Menyesuaikan" class="form-control form-control-sm">
                                    </td>
                                    <td>
                                        <span class="badge {{ $s->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                            {{ $s->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3">Simpan</button>
                                </form>
                                        <form method="POST" action="{{ route('admin.master.services.toggle', $s) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                                {{ $s->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 2: AREA LAYANAN --}}
    @if ($tab === 'area')
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="h6 mb-3">Tambah Kecamatan / Area Layanan</h2>
                <form method="POST" action="{{ route('admin.master.areas.store') }}" class="row g-2">
                    @csrf
                    <div class="col-12 col-md-9">
                        <input type="text" name="name" class="form-control" placeholder="Nama kecamatan atau kota" required>
                    </div>
                    <div class="col-12 col-md-3 d-grid">
                        <button type="submit" class="btn btn-primary rounded-pill">Tambah Area</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Area</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($areas as $a)
                            <tr>
                                <form method="POST" action="{{ route('admin.master.areas.update', $a) }}">
                                    @csrf
                                    @method('PUT')
                                    <td>
                                        <input type="text" name="name" value="{{ $a->name }}" class="form-control form-control-sm" required>
                                    </td>
                                    <td>
                                        <span class="badge {{ $a->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                            {{ $a->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3">Simpan</button>
                                </form>
                                        <form method="POST" action="{{ route('admin.master.areas.toggle', $a) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                                {{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 3: TEKNISI --}}
    @if ($tab === 'teknisi')
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="h6 mb-3">Tambah Teknisi Baru</h2>
                <form method="POST" action="{{ route('admin.master.technicians.store') }}" class="row g-2 align-items-center">
                    @csrf
                    <div class="col-12 col-md-4">
                        <input type="text" name="name" class="form-control" placeholder="Nama lengkap teknisi" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <input type="tel" name="phone" class="form-control" placeholder="No. WhatsApp (0812...)" required>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="show_phone" value="1" id="new_show_phone">
                            <label class="form-check-label small" for="new_show_phone">Tampilkan nomor ke pelanggan</label>
                        </div>
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="submit" class="btn btn-primary rounded-pill">Tambah Teknisi</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Teknisi</th>
                            <th>No. WhatsApp</th>
                            <th>Tampil ke Pelanggan</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($technicians as $t)
                            @php
                                $localPhone = $t->phone ? '0' . substr($t->phone, 2) : '';
                            @endphp
                            <tr>
                                <form method="POST" action="{{ route('admin.master.technicians.update', $t) }}">
                                    @csrf
                                    @method('PUT')
                                    <td>
                                        <input type="text" name="name" value="{{ $t->name }}" class="form-control form-control-sm" required>
                                    </td>
                                    <td>
                                        <input type="tel" name="phone" value="{{ $localPhone }}" class="form-control form-control-sm" required>
                                    </td>
                                    <td>
                                        <input class="form-check-input" type="checkbox" name="show_phone" value="1" @checked($t->show_phone)>
                                    </td>
                                    <td>
                                        <span class="badge {{ $t->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                            {{ $t->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3">Simpan</button>
                                </form>
                                        <form method="POST" action="{{ route('admin.master.technicians.toggle', $t) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                                {{ $t->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection