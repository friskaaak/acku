@extends('admin.layouts.admin')

@section('title', 'Tambah Informasi Chatbot')

@section('content')
<div class="container py-4" style="max-width: 860px;">
    <a href="{{ route('admin.chatbot.index') }}" class="small text-decoration-none">&larr; Kembali ke daftar</a>
    <h1 class="h3 my-3">Tambah Informasi</h1>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">Ada data yang belum benar. Cek kolom yang ditandai merah, ya.</div>
    @endif

    @include('admin.chatbot._form', [
        'item' => $item,
        'categories' => $categories,
        'action' => route('admin.chatbot.store'),
        'method' => 'POST',
    ])
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-chatbot.js') }}"></script>
@endpush