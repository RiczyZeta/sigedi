<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIGEDI')</title>
    {{-- Layout de respaldo: solo se usa si el instalador no encontró un layout con @yield --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f5; }
        .s6-nav { background: #0f4d2c; border-bottom: 3px solid #f2c200; box-shadow: 0 2px 0 #c62828; }
        .s6-nav .nav-link, .s6-nav .navbar-brand { color: #fff; }
        .s6-nav .nav-link.active, .s6-nav .nav-link:hover { color: #f2c200; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg s6-nav mb-4" data-bs-theme="dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ url('/') }}">SIGEDI <small class="fw-normal d-block" style="font-size: .7rem;">I.E. INA 54 – Tambogrande</small></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#s6-menu" aria-controls="s6-menu" aria-expanded="false" aria-label="Menú">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="s6-menu">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="{{ url('/') }}"><i class="bi bi-grid-1x2"></i> Panel</a></li>
                    @include('sprint6.partials.menu')
                </ul>
                @auth
                    <span class="navbar-text text-white small me-3">{{ auth()->user()->name }}</span>
                    @if (\Illuminate\Support\Facades\Route::has('logout'))
                        <form method="POST" action="{{ route('logout') }}" class="d-inline">
                            @csrf
                            <button class="btn btn-outline-light btn-sm" type="submit"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</button>
                        </form>
                    @endif
                @endauth
            </div>
        </div>
    </nav>

    <main class="container pb-5">
        @yield('content')
    </main>

    <footer class="text-center text-secondary small pb-4">SIGEDI · I.E. INA 54 – Tambogrande · {{ date('Y') }}</footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
