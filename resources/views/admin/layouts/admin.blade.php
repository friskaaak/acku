<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') | Admin ACKU</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Braah+One&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/acku.css') }}" rel="stylesheet">

    <style>
        .admin-shell {
            display: flex;
            min-height: 100vh;
            background-color: #f6f7f9;
        }
        .admin-sidebar {
            width: 256px;
            flex-shrink: 0;
            background: #ffffff;
            border-right: 1px solid rgba(15, 23, 42, 0.08);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            z-index: 1030;
        }
        .admin-sidebar-brand {
            padding: 1.15rem 1.25rem;
            border-bottom: 1px solid rgba(15, 23, 42, 0.06);
        }
        .admin-nav-section {
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #64748b;
            padding: 0.9rem 1.25rem 0.35rem;
        }
        .admin-nav-link {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.58rem 0.9rem;
            margin: 0.12rem 0.75rem;
            border-radius: 0.65rem;
            color: #334155;
            font-size: 0.92rem;
            font-weight: 500;
            text-decoration: none;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .admin-nav-link:hover {
            background-color: #f1f5f9;
            color: #0f172a;
        }
        .admin-nav-link.active {
            background-color: #e8f1ff;
            color: #0d6efd;
            font-weight: 600;
        }
        .admin-main-wrap {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }
        .admin-topbar {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid rgba(15, 23, 42, 0.07);
            padding: 0.75rem 1.5rem;
        }
        .admin-content {
            flex: 1;
            padding: 1.5rem;
        }
        @media (max-width: 991.98px) {
            .admin-sidebar {
                position: fixed;
                left: -268px;
                top: 0;
                bottom: 0;
                transition: left 0.2s ease;
                box-shadow: 0 12px 32px rgba(15, 23, 42, 0.15);
            }
            .admin-sidebar.show {
                left: 0;
            }
            .admin-content {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    @hasSection('hide_nav')
        <main class="container py-4">
            @include('partials.alerts')
            @yield('content')
        </main>
    @else
        <div class="admin-shell">
            <aside id="adminSidebar" class="admin-sidebar" aria-label="Navigasi Admin">
                <div>
                    <div class="admin-sidebar-brand d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <a class="navbar-brand acku-logo fs-5 mb-0" href="{{ route('admin.dashboard') }}">ACKU</a>
                            <span class="badge text-bg-dark rounded-pill">Admin</span>
                        </div>
                        <button type="button" class="btn btn-sm btn-light d-lg-none" id="closeSidebarBtn" aria-label="Tutup menu">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>

                    <div class="admin-nav-section">Utama</div>
                    <nav>
                        <a class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                           href="{{ route('admin.dashboard') }}">
                            <i class="bi bi-speedometer2"></i>
                            <span>Dashboard</span>
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}"
                           href="{{ route('admin.bookings.index') }}">
                            <i class="bi bi-calendar2-check"></i>
                            <span>Pesanan</span>
                        </a>
                    </nav>

                    <div class="admin-nav-section">Operasional &amp; Data</div>
                    <nav>
                        <a class="admin-nav-link {{ request()->routeIs('admin.master.*') ? 'active' : '' }}"
                           href="{{ route('admin.master.index') }}">
                            <i class="bi bi-database-gear"></i>
                            <span>Master Data</span>
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}"
                           href="{{ route('admin.reviews.index') }}">
                            <i class="bi bi-star-half"></i>
                            <span>Ulasan</span>
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('admin.whatsapp.*') ? 'active' : '' }}"
                           href="{{ route('admin.whatsapp.templates') }}">
                            <i class="bi bi-whatsapp"></i>
                            <span>Template WhatsApp</span>
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('admin.chatbot.*') ? 'active' : '' }}"
                           href="{{ route('admin.chatbot.index') }}">
                            <i class="bi bi-robot"></i>
                            <span>Pengetahuan Chatbot</span>
                        </a>
                    </nav>
                </div>

                <div class="p-3 border-top bg-light-subtle">
                    <div class="small fw-semibold text-dark mb-2">
                        <i class="bi bi-person-circle me-1 text-primary"></i>
                        {{ auth()->user()->name ?? auth()->user()->username ?? 'Administrator' }}
                    </div>
                    <form method="POST" action="{{ route('admin.logout') }}" class="mb-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill w-100">
                            <i class="bi bi-box-arrow-right me-1"></i>Keluar
                        </button>
                    </form>
                </div>
            </aside>

            <div class="admin-main-wrap">
                <header class="admin-topbar d-flex align-items-center justify-content-between sticky-top">
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" id="openSidebarBtn" aria-label="Buka menu">
                            <i class="bi bi-list fs-6"></i>
                        </button>
                        <span class="fw-semibold text-dark">@yield('title', 'Dashboard')</span>
                    </div>
                    <div class="small text-secondary d-none d-sm-block">
                        {{ now()->locale('id')->translatedFormat('l, j F Y') }} &bull; WIB
                    </div>
                </header>

                <main class="admin-content">
                    @include('partials.alerts')
                    @yield('content')
                </main>
            </div>
        </div>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/acku.js') }}"></script>
    <script>
        (function () {
            const sidebar = document.getElementById('adminSidebar');
            const openBtn = document.getElementById('openSidebarBtn');
            const closeBtn = document.getElementById('closeSidebarBtn');
            if (openBtn && sidebar) {
                openBtn.addEventListener('click', () => sidebar.classList.add('show'));
            }
            if (closeBtn && sidebar) {
                closeBtn.addEventListener('click', () => sidebar.classList.remove('show'));
            }
        })();
    </script>
    @stack('scripts')
</body>
</html>