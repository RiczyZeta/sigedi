@extends(config('sigedi.vista.layout', 'layouts.app'))

@section('title', 'Panel de indicadores · SIGEDI')
@section('titulo', 'Panel de indicadores')

@section(config('sigedi.vista.seccion', 'content'))
@include('sprint6._estilos')
@php
    $F = \App\Support\Sprint6\Formato::class;
    $r = $datos['resumen'];
    $totalDispositivos = collect($datos['dispositivos_estado'])->sum('total');
@endphp

<div class="s6">
    <div class="s6-encabezado">
        <div>
            <h1 class="s6-titulo"><i class="bi bi-graph-up-arrow me-1" aria-hidden="true"></i> Panel de indicadores</h1>
            <p class="s6-sub">Calculado desde la base de datos de SIGEDI · {{ $periodo->descripcion() }} · actualizado {{ now()->format('d/m/Y H:i') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('indicadores.pdf', $periodo->parametros()) }}" class="btn btn-success btn-sm">
                <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ $pdfDisponible ? 'Descargar PDF' : 'Versión imprimible' }}
            </a>
            <a href="{{ route('reportes.index') }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-download" aria-hidden="true"></i> Exportar reportes
            </a>
        </div>
    </div>

    @include('sprint6._mensajes')

    {{-- Filtro único del periodo: afecta a todo el panel --}}
    <form method="GET" action="{{ route('indicadores.index') }}" class="s6-filtros" id="s6-filtro-periodo">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-xl-auto">
                <span class="form-label d-block">Periodo de las incidencias</span>
                <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Periodo">
                    @foreach (\App\Support\Sprint6\Periodo::OPCIONES as $valor => $texto)
                        <input type="radio" class="btn-check" name="rango" id="s6-rango-{{ $valor }}" value="{{ $valor }}" autocomplete="off" @checked($periodo->rango === $valor)>
                        <label class="btn btn-outline-success" for="s6-rango-{{ $valor }}">{{ $texto }}</label>
                    @endforeach
                </div>
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label" for="s6-desde">Desde</label>
                <input type="date" class="form-control form-control-sm" id="s6-desde" name="desde" value="{{ $periodo->rango === 'personalizado' ? $periodo->desde?->format('Y-m-d') : '' }}">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label" for="s6-hasta">Hasta</label>
                <input type="date" class="form-control form-control-sm" id="s6-hasta" name="hasta" value="{{ $periodo->rango === 'personalizado' ? $periodo->hasta?->format('Y-m-d') : '' }}">
            </div>
            <div class="col-12 col-md-auto">
                <button type="submit" class="btn btn-success btn-sm w-100"><i class="bi bi-funnel" aria-hidden="true"></i> Aplicar</button>
            </div>
        </div>
    </form>

    {{-- Cifra principal y fichas de indicadores --}}
    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-4">
            <div class="s6-card">
                <div class="s6-kpi-label">Tiempo promedio de atención · OE3</div>
                <div class="s6-hero-valor">{{ $F::horas($r['tiempo_atencion_h']) }}</div>
                <div class="s6-kpi-nota">Del registro al cierre · {{ $r['tiempo_atencion_n'] }} {{ $r['tiempo_atencion_n'] === 1 ? 'incidencia cerrada' : 'incidencias cerradas' }} en el periodo</div>
                <div class="s6-kpi-nota">Tiempo hasta asignar técnico: <strong>{{ $F::horas($r['tiempo_asignacion_h']) }}</strong></div>
            </div>
        </div>
        <div class="col-12 col-xl-8">
            <div class="row g-3">
                <div class="col-6 col-md-4">
                    <div class="s6-card">
                        <div class="s6-kpi-label">Dispositivos registrados</div>
                        <div class="s6-kpi-valor">{{ $r['dispositivos_total'] }}</div>
                        <div class="s6-kpi-nota">{{ $r['dispositivos_operativos'] }} operativos · {{ $F::porcentaje($r['dispositivos_operativos_pct'], 0) }} del parque en uso</div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="s6-card">
                        <div class="s6-kpi-label">Incidencias abiertas</div>
                        <div class="s6-kpi-valor">{{ $r['abiertas'] }}</div>
                        <div class="s6-kpi-nota">{{ $r['resueltas_sin_cerrar'] }} {{ $r['resueltas_sin_cerrar'] === 1 ? 'resuelta' : 'resueltas' }} por confirmar cierre</div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="s6-card">
                        <div class="s6-kpi-label">Críticas abiertas</div>
                        <div class="s6-kpi-valor">
                            @if ($r['criticas_abiertas'] > 0)
                                <i class="bi bi-exclamation-octagon-fill text-danger fs-5 align-middle" aria-hidden="true"></i>
                            @endif
                            {{ $r['criticas_abiertas'] }}
                        </div>
                        <div class="s6-kpi-nota">{{ $r['criticas_abiertas'] > 0 ? 'Requieren atención inmediata' : 'Sin incidencias críticas pendientes' }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="s6-card">
                        <div class="s6-kpi-label">Registradas en el periodo</div>
                        <div class="s6-kpi-valor">{{ $r['registradas_periodo'] }}</div>
                        <div class="s6-kpi-nota">{{ $r['cerradas_periodo'] }} ya cerradas</div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="s6-card">
                        <div class="s6-kpi-label">Reportadas por WhatsApp</div>
                        <div class="s6-kpi-valor">{{ $r['whatsapp_periodo'] }}</div>
                        <div class="s6-kpi-nota">{{ $F::porcentaje($r['whatsapp_pct'], 0) }} de las registradas en el periodo</div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="s6-card">
                        <div class="s6-kpi-label">Equipos fuera de servicio</div>
                        <div class="s6-kpi-valor">{{ $r['dispositivos_inoperativos'] + $r['dispositivos_mantenimiento'] }}</div>
                        <div class="s6-kpi-nota">{{ $r['dispositivos_inoperativos'] }} inoperativos · {{ $r['dispositivos_mantenimiento'] }} en mantenimiento</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        {{-- Dispositivos por estado: un todo dividido en partes (barra segmentada) --}}
        <div class="col-12 col-lg-5">
            <div class="s6-card">
                <h2 class="s6-card-titulo">Dispositivos por estado</h2>
                <p class="s6-card-sub">Estado operativo actual de los {{ $totalDispositivos }} dispositivos del inventario</p>
                @if ($totalDispositivos > 0)
                    <div class="s6-seg" role="img" aria-label="Dispositivos por estado: {{ collect($datos['dispositivos_estado'])->map(fn ($e) => $e['etiqueta'].' '.$e['total'])->implode(', ') }}">
                        @foreach ($datos['dispositivos_estado'] as $e)
                            @if ($e['total'] > 0)
                                @php $participacion = $e['total'] * 100 / $totalDispositivos; @endphp
                                <div style="flex: {{ $e['total'] }} 1 0; background: {{ $e['color'] }}; color: {{ $e['texto'] }};" title="{{ $e['etiqueta'] }}: {{ $e['total'] }} ({{ $F::porcentaje($participacion) }})">
                                    @if ($participacion >= 15)
                                        {{ $F::porcentaje($participacion, 0) }}
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                    <ul class="s6-leyenda">
                        @foreach ($datos['dispositivos_estado'] as $e)
                            <li>
                                <span class="s6-punto" style="background: {{ $e['color'] }}"></span>
                                <i class="bi {{ $e['icono'] }} text-secondary" aria-hidden="true"></i>
                                <span>{{ $e['etiqueta'] }}</span>
                                <span class="ms-auto fw-semibold s6-num">{{ $e['total'] }}</span>
                                <span class="text-secondary small s6-num" style="min-width: 3rem">{{ $F::porcentaje($e['total'] * 100 / $totalDispositivos, 0) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="s6-vacio mb-0">Aún no hay dispositivos registrados.</p>
                @endif
            </div>
        </div>

        {{-- Incidencias por estado (flujo ITIL 4, en orden) --}}
        <div class="col-12 col-lg-7">
            <div class="s6-card">
                <h2 class="s6-card-titulo">Incidencias por estado</h2>
                <p class="s6-card-sub">Flujo ITIL 4 · registradas en el periodo</p>
                @include('sprint6.partials.barras', ['items' => $datos['incidencias_estado'], 'conBadge' => true])
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-6">
            <div class="s6-card">
                <h2 class="s6-card-titulo">Incidencias por categoría</h2>
                <p class="s6-card-sub">De mayor a menor · registradas en el periodo</p>
                @include('sprint6.partials.barras', ['items' => $datos['incidencias_categoria']])
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="s6-card">
                <h2 class="s6-card-titulo">Incidencias por prioridad</h2>
                <p class="s6-card-sub">Matriz impacto × urgencia · registradas en el periodo</p>
                @include('sprint6.partials.barras', ['items' => $datos['incidencias_prioridad'], 'conBadge' => true])
                @if (count($datos['incidencias_canal']) > 0)
                    <p class="s6-kpi-nota mt-3 mb-0">
                        Canal de registro: {{ collect($datos['incidencias_canal'])->map(fn ($c) => $c['etiqueta'].' '.$c['total'])->implode(' · ') }}
                    </p>
                @endif
            </div>
        </div>
    </div>

    {{-- Tendencia mensual --}}
    <div class="s6-card mb-3">
        <h2 class="s6-card-titulo">Incidencias registradas y cerradas por mes</h2>
        <p class="s6-card-sub">Registradas según su fecha de registro; cerradas según su fecha de cierre</p>
        <div class="s6-grafico">
            <canvas id="s6-tendencia" role="img" aria-label="Incidencias registradas y cerradas por mes"></canvas>
        </div>
        <details class="s6-datos">
            <summary>Ver los datos en tabla</summary>
            <div class="table-responsive mt-2">
                <table class="s6-tabla">
                    <thead>
                        <tr><th>Mes</th><th class="s6-num">Registradas</th><th class="s6-num">Cerradas</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($datos['tendencia'] as $m)
                            <tr><td>{{ $m['etiqueta'] }}</td><td class="s6-num">{{ $m['registradas'] }}</td><td class="s6-num">{{ $m['cerradas'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 {{ $esAdministrador ? 'col-lg-6' : '' }}">
            <div class="s6-card">
                <h2 class="s6-card-titulo">Dispositivos con más incidencias</h2>
                <p class="s6-card-sub">Candidatos a mantenimiento preventivo o reposición</p>
                @if (count($datos['top_dispositivos']) === 0)
                    <p class="s6-vacio mb-0">Sin incidencias en el periodo.</p>
                @else
                    <div class="table-responsive">
                        <table class="s6-tabla">
                            <thead><tr><th>Código</th><th>Equipo</th><th>Estado</th><th class="s6-num">Incidencias</th></tr></thead>
                            <tbody>
                                @foreach ($datos['top_dispositivos'] as $d)
                                    <tr>
                                        <td class="fw-semibold text-nowrap">
                                            @if (\Illuminate\Support\Facades\Route::has('reportes.ficha.pdf'))
                                                <a href="{{ route('reportes.ficha.pdf', ['dispositivo' => $d['id']]) }}" class="text-success text-decoration-none" title="Imprimir ficha">{{ $d['codigo'] }}</a>
                                            @else
                                                {{ $d['codigo'] }}
                                            @endif
                                        </td>
                                        <td>{{ $d['descripcion'] ?: '—' }}<div class="small text-secondary">{{ $d['ubicacion'] }}</div></td>
                                        <td><span class="badge {{ $d['badge'] }}">{{ $d['estado'] }}</span></td>
                                        <td class="s6-num fw-semibold">{{ $d['total'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        @if ($esAdministrador)
            <div class="col-12 col-lg-6">
                <div class="s6-card">
                    <h2 class="s6-card-titulo">Carga de trabajo por técnico</h2>
                    <p class="s6-card-sub">Abiertas asignadas hoy · cerradas y tiempo promedio en el periodo</p>
                    @if (count($datos['carga_tecnicos']) === 0)
                        <p class="s6-vacio mb-0">Todavía no hay incidencias asignadas.</p>
                    @else
                        <div class="table-responsive">
                            <table class="s6-tabla">
                                <thead><tr><th>Técnico</th><th class="s6-num">Abiertas</th><th class="s6-num">Cerradas</th><th class="s6-num">Tiempo prom.</th></tr></thead>
                                <tbody>
                                    @foreach ($datos['carga_tecnicos'] as $t)
                                        <tr>
                                            <td>{{ $t['nombre'] }}</td>
                                            <td class="s6-num fw-semibold">{{ $t['abiertas'] }}</td>
                                            <td class="s6-num">{{ $t['cerradas'] }}</td>
                                            <td class="s6-num">{{ $F::horas($t['promedio']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>

    <div class="row g-3 mb-2">
        <div class="col-12 col-lg-5">
            <div class="s6-card">
                <h2 class="s6-card-titulo">Tiempo de atención por prioridad</h2>
                <p class="s6-card-sub">Promedio del registro al cierre · incidencias cerradas del periodo</p>
                <div class="table-responsive">
                    <table class="s6-tabla">
                        <thead><tr><th>Prioridad</th><th class="s6-num">Cerradas</th><th class="s6-num">Promedio</th></tr></thead>
                        <tbody>
                            @foreach ($datos['tiempos']['por_prioridad'] as $p)
                                <tr>
                                    <td><span class="badge {{ $p['badge'] }}">{{ $p['etiqueta'] }}</span></td>
                                    <td class="s6-num">{{ $p['cantidad'] }}</td>
                                    <td class="s6-num fw-semibold">{{ $F::horas($p['promedio']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($datos['tiempos']['atencion']['cantidad'] > 0)
                    <p class="s6-kpi-nota mt-2 mb-0">
                        Mediana {{ $F::horas($datos['tiempos']['atencion']['mediana']) }} ·
                        mínimo {{ $F::horas($datos['tiempos']['atencion']['minimo']) }} ·
                        máximo {{ $F::horas($datos['tiempos']['atencion']['maximo']) }}
                    </p>
                @endif
            </div>
        </div>
        <div class="col-12 col-lg-7">
            <div class="s6-card">
                <h2 class="s6-card-titulo">Indicadores de los objetivos específicos</h2>
                <p class="s6-card-sub">Fórmulas de la Tabla 15 del informe, calculadas con los datos del sistema</p>
                @php $o = $datos['objetivos']; @endphp
                <div class="table-responsive">
                    <table class="s6-tabla">
                        <thead><tr><th>Objetivo</th><th>Indicador</th><th class="s6-num">Resultado</th></tr></thead>
                        <tbody>
                            <tr>
                                <td class="fw-semibold">OE2</td>
                                <td>Dispositivos en uso registrados con datos completos</td>
                                <td class="s6-num">{{ $F::porcentaje($o['oe2']['porcentaje']) }}<div class="small text-secondary">{{ $o['oe2']['completos'] }} de {{ $o['oe2']['en_uso'] }}</div></td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">OE3</td>
                                <td>Tiempo promedio de atención de incidencias</td>
                                <td class="s6-num">{{ $F::horasDetalle($o['oe3']['promedio']) }}<div class="small text-secondary">{{ $o['oe3']['cantidad'] }} cerradas</div></td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">OE5</td>
                                <td>Atención por WhatsApp: reportes recibidos, consultas a la base de conocimiento y avisos enviados</td>
                                <td class="s6-num">{{ $o['oe5']['reportes_whatsapp'] }} · {{ $o['oe5']['consultas_faq'] }} · {{ $o['oe5']['notificaciones']['enviadas'] }}/{{ $o['oe5']['notificaciones']['total'] }}</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">OE6</td>
                                <td>Actividades registradas en la bitácora (automáticas · manuales)</td>
                                <td class="s6-num">{{ $o['oe6']['total'] }}<div class="small text-secondary">{{ $o['oe6']['automaticas'] }} · {{ $o['oe6']['manuales'] }}</div></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="s6-kpi-nota mt-2 mb-0">El OE5 (% de consultas respondidas correctamente) y el OE4 (tiempo de consulta) se completan con la validación con usuarios; aquí se muestran los registros que los respaldan.</p>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('vendor/sigedi-sprint6/chart.umd.min.js') }}"></script>
<script>
    (function () {
        // Al escribir una fecha se activa el periodo «Personalizado»
        ['s6-desde', 's6-hasta'].forEach(function (id) {
            var campo = document.getElementById(id);
            if (campo) {
                campo.addEventListener('change', function () {
                    var p = document.getElementById('s6-rango-personalizado');
                    if (p) { p.checked = true; }
                });
            }
        });
        document.querySelectorAll('#s6-filtro-periodo input[name="rango"]').forEach(function (r) {
            r.addEventListener('change', function () {
                if (r.value !== 'personalizado') { r.form.submit(); }
            });
        });

        var lienzo = document.getElementById('s6-tendencia');
        if (!lienzo || typeof Chart === 'undefined') { return; }

        var meses = @json($datos['tendencia']);
        var cruz = {
            id: 's6Cruz',
            beforeDatasetsDraw: function (chart) {
                var activos = chart.tooltip ? chart.tooltip.getActiveElements() : [];
                if (!activos.length) { return; }
                var x = activos[0].element.x, y = chart.scales.y, ctx = chart.ctx;
                ctx.save();
                ctx.beginPath();
                ctx.moveTo(x, y.top);
                ctx.lineTo(x, y.bottom);
                ctx.lineWidth = 1;
                ctx.strokeStyle = '#c3c2b7';
                ctx.stroke();
                ctx.restore();
            }
        };
        var serie = function (nombre, campo, color) {
            return {
                label: nombre,
                data: meses.map(function (m) { return m[campo]; }),
                borderColor: color,
                backgroundColor: color,
                borderWidth: 2,
                tension: 0,
                pointRadius: 4,
                pointHoverRadius: 6,
                pointHitRadius: 14,
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                borderCapStyle: 'round',
                borderJoinStyle: 'round'
            };
        };

        new Chart(lienzo, {
            type: 'line',
            data: {
                labels: meses.map(function (m) { return m.etiqueta; }),
                datasets: [
                    serie('Registradas', 'registradas', '{{ \App\Support\Sprint6\Catalogo::COLOR_REGISTRADAS }}'),
                    serie('Cerradas', 'cerradas', '{{ \App\Support\Sprint6\Catalogo::COLOR_CERRADAS }}')
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'start',
                        labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, color: '#52514e', font: { size: 12 } }
                    },
                    tooltip: {
                        backgroundColor: '#1d2320',
                        padding: 10,
                        usePointStyle: true,
                        callbacks: {
                            label: function (c) { return ' ' + c.dataset.label + ': ' + c.parsed.y; }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false }, border: { color: '#c3c2b7' }, ticks: { color: '#6b706c' } },
                    y: { beginAtZero: true, ticks: { precision: 0, color: '#6b706c' }, grid: { color: '#e1e0d9' }, border: { display: false } }
                }
            },
            plugins: [cruz]
        });
    })();
</script>
@endsection
