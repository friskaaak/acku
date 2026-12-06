<footer class="acku-footer mt-5 pt-5 pb-3">
    <div class="container">
        <div class="row gy-4">
            <div class="col-12 col-lg-5">
                <span class="acku-logo d-inline-block mb-2">ACKU</span>
                <p class="mb-0 text-secondary">{{ config('acku.tagline') }}</p>
            </div>

            <div class="col-6 col-lg-2">
                <h6>Layanan</h6>
                <ul class="list-unstyled mb-0">
                    <li><a href="{{ url('/pesan?layanan=cuci-ac') }}">Cuci AC</a></li>
                    <li><a href="{{ url('/pesan?layanan=perbaikan-ac') }}">Perbaikan AC</a></li>
                    <li><a href="{{ url('/pesan?layanan=pasang-ac') }}">Pasang AC</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-2">
                <h6>Bantuan</h6>
                <ul class="list-unstyled mb-0">
                    <li><a href="{{ url('/cek-pesanan') }}">Cek Pesanan</a></li>
                    <li><a href="{{ url('/faq') }}">FAQ</a></li>
                    <li><a href="{{ url('/kontak') }}">Hubungi Kami</a></li>
                </ul>
            </div>

            <div class="col-12 col-lg-3">
                <h6>Tentang</h6>
                <ul class="list-unstyled mb-0">
                    <li><a href="{{ url('/tentang') }}">Tentang ACKU</a></li>
                    <li>
                        @auth
                            <a href="{{ route('admin.home') }}">Panel Admin</a>
                        @else
                            <a href="{{ route('admin.login') }}">Login Admin</a>
                        @endauth
                    </li>
                </ul>
            </div>
        </div>

        <hr class="my-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between gap-1 small text-secondary">
            <span>&copy; {{ date('Y') }} ACKU</span>
            <span>Pembayaran tunai (COD) ke teknisi setelah pekerjaan selesai</span>
        </div>
    </div>
</footer>