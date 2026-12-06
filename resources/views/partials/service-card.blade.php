@php
    $icons = [
        'cuci-ac' => 'bi-droplet',
        'perbaikan-ac' => 'bi-tools',
        'pasang-ac' => 'bi-snow',
        'bongkar-ac' => 'bi-box-seam',
        'bongkar-pasang-ac' => 'bi-arrow-repeat',
        'maintenance-ac' => 'bi-gear',
        'pemeriksaan-freon' => 'bi-thermometer-snow',
    ];
    $icon = $icons[$service->slug] ?? 'bi-wind';
@endphp

<div class="col">
    <div class="card service-card h-100">
        <div class="card-body d-flex flex-column">
            <span class="icon-circle mb-3"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
            <h3 class="h5 text-uppercase">{{ $service->name }}</h3>
            <p class="text-secondary flex-grow-1">{{ $service->description }}</p>
            <p class="fw-semibold mb-3">{{ \App\Support\Rupiah::startingFrom($service->base_price) }}</p>
            <a class="btn btn-primary rounded-pill" href="{{ url('/pesan') }}?layanan={{ $service->slug }}">Pesan Layanan Ini</a>
        </div>
    </div>
</div>