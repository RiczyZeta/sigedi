{{--
    SIGEDI · Sprint 6 — enlaces del menú principal.
    El instalador lo agrega al <ul class="navbar-nav"> de layouts/app.blade.php con:
        @include('sprint6.partials.menu')
--}}
@php
    $s6Usuario = auth()->user();
    $s6Listo = $s6Usuario && \Illuminate\Support\Facades\Route::has('indicadores.index');
    $s6Rol = $s6Listo ? \App\Support\Sprint6\RolSigedi::de($s6Usuario) : null;
@endphp
@if ($s6Listo)
    @if (in_array($s6Rol, ['administrador', 'tecnico'], true))
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle {{ request()->routeIs('indicadores.*', 'reportes.*', 'faq.*', 'whatsapp.*') ? 'active' : '' }}"
               href="{{ route('indicadores.index') }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-bar-chart-line" aria-hidden="true"></i> Reportes
            </a>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="{{ route('indicadores.index') }}"><i class="bi bi-graph-up-arrow me-2" aria-hidden="true"></i>Panel de indicadores</a></li>
                <li><a class="dropdown-item" href="{{ route('reportes.index') }}"><i class="bi bi-file-earmark-arrow-down me-2" aria-hidden="true"></i>Exportar reportes</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ route('faq.index') }}"><i class="bi bi-journal-text me-2" aria-hidden="true"></i>Preguntas frecuentes</a></li>
                @if ($s6Rol === 'administrador')
                    <li><a class="dropdown-item" href="{{ route('whatsapp.canal') }}"><i class="bi bi-whatsapp me-2" aria-hidden="true"></i>Canal WhatsApp</a></li>
                @endif
            </ul>
        </li>
    @else
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('ayuda') ? 'active' : '' }}" href="{{ route('ayuda') }}">
                <i class="bi bi-question-circle" aria-hidden="true"></i> Ayuda
            </a>
        </li>
    @endif
@endif
