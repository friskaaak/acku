@if ($areas->isEmpty())
    <p class="mb-0">Daftar area layanan belum diatur. Hubungi kami lewat WhatsApp untuk memastikan alamatmu terjangkau.</p>
@else
    <div class="d-flex flex-wrap gap-2">
        @foreach ($areas as $area)
            <span class="badge bg-acku-soft text-dark border fs-6 fw-normal">{{ $area->name }}{{ $area->is_sample ? ' (contoh)' : '' }}</span>
        @endforeach
    </div>
    @if ($areas->contains('is_sample', true))
        <p class="small text-secondary mt-2 mb-0">Daftar area di tampilan ini masih contoh dan belum menjadi data area operasional yang resmi.</p>
    @endif
@endif