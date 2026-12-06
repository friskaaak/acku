<section class="container mt-4">
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <div class="bg-acku-soft rounded-4 p-3 d-flex align-items-center gap-3 h-100">
                <i class="bi bi-cash-coin fs-2" aria-hidden="true"></i>
                <span class="fw-semibold">Bayar tunai setelah pekerjaan selesai (COD)</span>
            </div>
        </div>
        <div class="col-12 col-md-6">
            <div class="bg-acku-soft rounded-4 p-3 d-flex align-items-center gap-3 h-100">
                <i class="bi bi-shield-check fs-2" aria-hidden="true"></i>
                <div>
                    <span class="fw-semibold d-block">Garansi pengerjaan {{ config('acku.warranty.days') }} hari</span>
                    <small class="text-secondary">{{ config('acku.warranty.terms') }}</small>
                </div>
            </div>
        </div>
    </div>
</section>