<nav class="navbar navbar-expand-lg acku-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand acku-logo" href="{{ route('home') }}">ACKU</a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="offcanvas"
                data-bs-target="#menuUtama" aria-controls="menuUtama" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="offcanvas-lg offcanvas-end" tabindex="-1" id="menuUtama" aria-labelledby="menuUtamaLabel">
            <div class="offcanvas-header">
                <span class="acku-logo" id="menuUtamaLabel">ACKU</span>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#menuUtama" aria-label="Tutup menu"></button>
            </div>
            <div class="offcanvas-body align-items-lg-center justify-content-lg-end gap-lg-2">
                <ul class="navbar-nav mb-3 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('layanan') ? 'active' : '' }}" href="{{ url('/layanan') }}">Layanan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ url('/#cara-kerja') }}">Cara Kerja</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('tentang') ? 'active' : '' }}" href="{{ url('/tentang') }}">Tentang</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('cek-pesanan*') ? 'active' : '' }}" href="{{ url('/cek-pesanan') }}">Cek Pesanan</a>
                    </li>
                </ul>
                <div class="d-grid d-lg-flex gap-2">
                    <a class="btn btn-primary rounded-pill px-4" href="{{ url('/pesan') }}">Pesan Sekarang</a>
                    @auth
                        <a class="btn btn-outline-primary rounded-pill px-3" href="{{ route('admin.home') }}">
                            <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i>Panel Admin
                        </a>
                    @else
                        <a class="btn btn-outline-primary rounded-pill px-3" href="{{ route('admin.login') }}">
                            <i class="bi bi-person-lock me-1" aria-hidden="true"></i>Login Admin
                        </a>
                    @endauth
                    
                </div>
            </div>
        </div>
    </div>
</nav>