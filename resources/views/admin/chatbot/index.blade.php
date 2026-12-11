@extends('admin.layouts.admin')

@section('title', 'Pengetahuan Chatbot')

@section('content')
<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1">Pengetahuan Chatbot</h1>
            <p class="text-secondary mb-0">
                {{ $totalAktif }} aktif dari {{ $total }} informasi. Perubahan langsung dipakai chatbot pada pertanyaan berikutnya.
            </p>
        </div>
        <a class="btn btn-primary rounded-pill px-4" href="{{ route('admin.chatbot.create') }}">+ Tambah Informasi</a>
    </div>

    <form method="GET" action="{{ route('admin.chatbot.index') }}" class="row g-2 mb-3">
        <div class="col-12 col-md-5">
            <label for="q" class="visually-hidden">Cari</label>
            <input type="search" id="q" name="q" value="{{ $q }}" class="form-control"
                   placeholder="Cari judul, pertanyaan, kata kunci, atau jawaban">
        </div>
        <div class="col-6 col-md-3">
            <label for="kategori" class="visually-hidden">Kategori</label>
            <select id="kategori" name="kategori" class="form-select">
                <option value="">Semua kategori</option>
                @foreach ($categories as $slug => $nama)
                    <option value="{{ $slug }}" @selected($kategori === $slug)>{{ $nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="status" class="visually-hidden">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">Semua status</option>
                <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
            </select>
        </div>
        <div class="col-12 col-md-2 d-grid">
            <button type="submit" class="btn btn-primary">Cari</button>
        </div>
    </form>

    @if ($q !== '' || $kategori !== '' || $status !== '')
        <p class="small mb-2">Filter aktif. <a href="{{ route('admin.chatbot.index') }}">Reset filter</a></p>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Judul</th>
                        <th>Kategori</th>
                        <th>Kata kunci</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td style="min-width: 14rem;">
                                <a href="{{ route('admin.chatbot.show', $item) }}" class="fw-semibold text-decoration-none">{{ $item->title }}</a>
                                @if ($item->seed_key)
                                    <span class="badge text-bg-light border ms-1">Bawaan</span>
                                @endif
                                @if ($item->question)
                                    <div class="small text-secondary">{{ \Illuminate\Support\Str::limit($item->question, 70) }}</div>
                                @endif
                            </td>
                            <td><span class="badge text-bg-light border">{{ $item->categoryLabel() }}</span></td>
                            <td class="small text-secondary" style="min-width: 10rem;">{{ \Illuminate\Support\Str::limit((string) $item->keywords, 50) ?: '-' }}</td>
                            <td>
                                @if ($item->is_active)
                                    <span class="badge text-bg-success">Aktif</span>
                                @else
                                    <span class="badge text-bg-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.chatbot.show', $item) }}">Lihat</a>
                                <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.chatbot.edit', $item) }}">Ubah</a>
                                <form method="POST" action="{{ route('admin.chatbot.toggle', $item) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <button type="button" class="btn btn-outline-danger btn-sm"
                                        data-bs-toggle="modal" data-bs-target="#hapusModal"
                                        data-action="{{ route('admin.chatbot.destroy', $item) }}"
                                        data-title="{{ $item->title }}"
                                        data-seeded="{{ $item->seed_key ? '1' : '0' }}">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-secondary py-4">Tidak ada informasi yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($items->total() > 0)
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 mt-3">
            <span class="small text-secondary">
                Menampilkan {{ $items->firstItem() }}&ndash;{{ $items->lastItem() }} dari {{ $items->total() }} informasi
            </span>
            {{ $items->links('pagination::bootstrap-5') }}
        </div>
    @endif

    {{-- Bagian Baru: Pertanyaan Pelanggan yang Gagal Terjawab / Dinilai Kurang Tepat --}}
    @if (isset($unansweredLogs) && $unansweredLogs->isNotEmpty())
        <div class="card border-warning mt-4">
            <div class="card-header bg-warning-subtle d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h6 mb-0 fw-bold">Pertanyaan Pelanggan Perlu Ditinjau ({{ $unansweredLogs->count() }})</h2>
                    <small class="text-secondary">Pertanyaan yang belum cocok dengan FAQ atau dinilai kurang tepat oleh pengguna.</small>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Pertanyaan Pelanggan</th>
                            <th>Jawaban Bot</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($unansweredLogs as $log)
                            <tr>
                                <td style="min-width: 14rem;">
                                    <div class="fw-semibold">"{{ $log->user_message_masked }}"</div>
                                    <small class="text-secondary">{{ $log->created_at->diffForHumans() }}</small>
                                </td>
                                <td class="small text-secondary" style="max-width: 22rem;">
                                    {{ \Illuminate\Support\Str::limit($log->bot_reply, 110) }}
                                </td>
                                <td>
                                    @if ($log->is_helpful === false)
                                        <span class="badge text-bg-danger">Dinilai Kurang Tepat</span>
                                    @else
                                        <span class="badge text-bg-warning">Tidak Cocok FAQ</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.chatbot.create', ['question' => $log->user_message_masked, 'from_log_id' => $log->id]) }}"
                                       class="btn btn-primary btn-sm rounded-pill px-3">
                                        + Jadikan FAQ
                                    </a>

                                    <form action="{{ route('admin.chatbot.logs.dismiss', $log) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                            Abaikan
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

@include('admin.chatbot._delete-modal')
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-chatbot.js') }}"></script>
@endpush