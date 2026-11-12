{{--
    Opcional (HU23): tarjeta resumen para el panel principal (DashboardController del Sprint 1/2).
    Uso, al final de panel.blade.php:
        @include('sprint6.partials.resumen-panel')
--}}
@php
    $s6Usuario = auth()->user();
    $s6Ver = $s6Usuario
        && \Illuminate\Support\Facades\Route::has('indicadores.index')
        && \App\Support\Sprint6\RolSigedi::tiene($s6Usuario, 'administrador', 'tecnico');
    $s6Resumen = $s6Ver ? app(\App\Services\Sprint6\Indicadores::class)->resumenRapido() : null;
@endphp
@if ($s6Resumen)
    <div class="card border-0 shadow-sm mt-3">
        <div class="card-body d-flex flex-wrap align-items-center gap-4">
            <div>
                <div class="small text-secondary">Incidencias abiertas</div>
                <div class="fs-4 fw-semibold">{{ $s6Resumen['abiertas'] }}</div>
            </div>
            <div>
                <div class="small text-secondary">Críticas abiertas</div>
                <div class="fs-4 fw-semibold">
                    @if ($s6Resumen['criticas_abiertas'] > 0)
                        <i class="bi bi-exclamation-octagon-fill text-danger fs-6" aria-hidden="true"></i>
                    @endif
                    {{ $s6Resumen['criticas_abiertas'] }}
                </div>
            </div>
            <div>
                <div class="small text-secondary">Tiempo promedio de atención</div>
                <div class="fs-4 fw-semibold">{{ \App\Support\Sprint6\Formato::horas($s6Resumen['tiempo_atencion_h']) }}</div>
            </div>
            <a href="{{ route('indicadores.index') }}" class="btn btn-success btn-sm ms-auto"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Ver panel de indicadores</a>
        </div>
    </div>
@endif
