@extends('admin.layouts.admin')

@section('title', $item->title)

@section('content')
<div class="container py-4" style="max-width: 860px;">
    <a href="{{ route('admin.chatbot.index') }}" class="small text-decoration-none">&larr; Kembali ke daftar</a>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2 my-3">
        <div>
            <h1 class="h3 mb-1">{{ $item->title }}</h1>
            <span class="badge text-bg-light border">{{ $item->categoryLabel() }}</span>
            @if ($item->is_active)
                <span class="badge text-bg-success">Aktif</span>
            @else
                <span class="badge text-bg-secondary">Nonaktif</span>
            @endif
            @if ($item->seed_key)
                <span class="badge text-bg-light border">Bawaan</span>
            @endif
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary rounded-pill px-3" href="{{ route('admin.chatbot.edit', $item) }}">Ubah</a>
            <form method="POST" action="{{ route('admin.chatbot.toggle', $item) }}" class="d-inline">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-outline-secondary rounded-pill px-3">{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </form>
            <button type="button" class="btn btn-outline-danger rounded-pill px-3"
                    data-bs-toggle="modal" data-bs-target="#hapusModal"
                    data-action="{{ route('admin.chatbot.destroy', $item) }}"
                    data-title="{{ $item->title }}"
                    data-seeded="{{ $item->seed_key ? '1' : '0' }}">Hapus</button>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <dl class="row mb-0 detail-list">
                <dt class="col-12 col-md-3">Pertanyaan</dt>
                <dd class="col-12 col-md-9">{{ $item->question ?: '-' }}</dd>

                <dt class="col-12 col-md-3">Jawaban resmi</dt>
                <dd class="col-12 col-md-9">{!! nl2br(e($item->answer)) !!}</dd>

                <dt class="col-12 col-md-3">Kata kunci</dt>
                <dd class="col-12 col-md-9">
                    @forelse ($item->keywordList() as $kata)
                        <span class="badge text-bg-light border">{{ $kata }}</span>
                    @empty
                        -
                    @endforelse
                </dd>

                <dt class="col-12 col-md-3">Asal</dt>
                <dd class="col-12 col-md-9">{{ $item->seed_key ? 'Bawaan seeder' : 'Dibuat admin' }}</dd>

                <dt class="col-12 col-md-3">Dibuat</dt>
                <dd class="col-12 col-md-9">{{ $item->created_at?->locale('id')->translatedFormat('j M Y, H.i') ?? '-' }}</dd>

                <dt class="col-12 col-md-3">Terakhir diubah</dt>
                <dd class="col-12 col-md-9">{{ $item->updated_at?->locale('id')->translatedFormat('j M Y, H.i') ?? '-' }}</dd>
            </dl>
        </div>
    </div>
</div>

@include('admin.chatbot._delete-modal')
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-chatbot.js') }}"></script>
@endpush