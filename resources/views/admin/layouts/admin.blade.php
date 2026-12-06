<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') | Admin ACKU</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Braah+One&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/acku.css') }}" rel="stylesheet">
</head>
<body class="bg-light">
    @hasSection('hide_nav')
    @else
        <nav class="navbar acku-navbar sticky-top">
            <div class="container">
                <div class="d-flex align-items-center flex-wrap gap-2 gap-md-3">
                    <a class="navbar-brand acku-logo me-0" href="{{ route('admin.bookings.index') }}">ACKU</a>
                    <span class="badge text-bg-dark">Admin</span>
                    <a class="nav-link px-2 {{ request()->routeIs('admin.bookings.*') ? 'fw-bold' : '' }}"
                       href="{{ route('admin.bookings.index') }}">Pesanan</a>
                    <a class="nav-link px-2 {{ request()->routeIs('admin.reviews.*') ? 'fw-bold' : '' }}"
                       href="{{ route('admin.reviews.index') }}">Ulasan</a>
                    <a class="nav-link px-2 {{ request()->routeIs('admin.master.*') ? 'fw-bold' : '' }}"
                       href="{{ route('admin.master.index') }}">Master Data</a>
                    <a class="nav-link px-2 {{ request()->routeIs('admin.chatbot.*') ? 'fw-bold' : '' }}"
                       href="{{ route('admin.chatbot.index') }}">Pengetahuan Chatbot</a>
                    <a class="nav-link px-2 {{ request()->routeIs('admin.whatsapp.*') ? 'fw-bold' : '' }}"
                       href="{{ route('admin.whatsapp.templates') }}">Template WhatsApp</a>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}" class="mb-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill px-3">Keluar</button>
                </form>
            </div>
        </nav>
    @endif

    <main>
        @include('partials.alerts')
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/acku.js') }}"></script>
    @stack('scripts')
</body>
</html>