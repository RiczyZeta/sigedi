@extends(config('sigedi.vista.layout', 'layouts.app'))

@section('title', 'Reportes · SIGEDI')
@section('titulo', 'Reportes')

@section(config('sigedi.vista.seccion', 'content'))
@include('sprint6._estilos')

<div class="s6">
    <div class="s6-encabezado">
        <div>
            <h1 class="s6-titulo"><i class="bi bi-file-earmark-arrow-down me-1" aria-hidden="true"></i> Reportes y exportación</h1>
            <p class="s6-sub">PDF y Excel con encabezado institucional · los archivos respetan los filtros que elija</p>
        </div>
        <a href="{{ route('indicadores.index') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Panel de indicadores</a>
    </div>

    @include('sprint6._mensajes')

    @unless ($pdfDisponible)
        <div class="alert alert-warning small d-flex gap-2" role="alert">
            <i class="bi bi-info-circle-fill mt-1" aria-hidden="true"></i>
            <div>Para descargar los PDF directamente instale dompdf en la terminal de Laragon:
                <code>composer require barryvdh/laravel-dompdf</code>. Mientras tanto, el botón PDF abre una versión imprimible
                (Ctrl + P › Guardar como PDF).</div>
        </div>
    @endunless

    <div class="row g-3">
        {{-- HU08: inventario --}}
        <div class="col-12">
            <div class="s6-card">
                <h2 class="s6-card-titulo"><i class="bi bi-pc-display me-1" aria-hidden="true"></i> Inventario de dispositivos (HU08)</h2>
                <p class="s6-card-sub">Para informar a la Dirección. Deje los filtros vacíos para exportar el inventario completo.</p>
                <form method="GET" action="{{ route('reportes.inventario.excel') }}" class="row g-2 align-items-end">
                    <div class="col-12 col-md-4">
                        <label class="form-label small mb-1" for="inv-q">Código, serie, marca o modelo</label>
                        <input type="search" id="inv-q" name="q" value="{{ $filtrosInventario['q'] }}" class="form-control form-control-sm" placeholder="Ej.: DIS-0012, dis 12 o Epson">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-1" for="inv-tipo">Tipo</label>
                        <select id="inv-tipo" name="tipo" class="form-select form-select-sm">
                            <option value="">Todos</option>
                            @foreach ($opcionesInventario['tipos'] as $tipo)
                                <option value="{{ $tipo }}" @selected($filtrosInventario['tipo'] === $tipo)>{{ $tipo }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small mb-1" for="inv-ubicacion">Ubicación</label>
                        <select id="inv-ubicacion" name="ubicacion_id" class="form-select form-select-sm">
                            <option value="">Todas</option>
                            @foreach ($opcionesInventario['ubicaciones'] as $u)
                                <option value="{{ $u->id }}" @selected($filtrosInventario['ubicacion'] === (string) $u->id)>{{ $u->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-1" for="inv-estado">Estado</label>
                        <select id="inv-estado" name="estado" class="form-select form-select-sm">
                            <option value="">Todos</option>
                            @foreach ($opcionesInventario['estados'] as $e)
                                <option value="{{ $e['valor'] }}" @selected($filtrosInventario['estado'] === $e['valor'])>{{ $e['etiqueta'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-auto ms-md-auto d-flex gap-2">
                        <button type="submit" formaction="{{ route('reportes.inventario.pdf') }}" formtarget="_blank" class="btn btn-success btn-sm">
                            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> PDF
                        </button>
                        <button type="submit" formaction="{{ route('reportes.inventario.excel') }}" class="btn btn-outline-success btn-sm">
                            <i class="bi bi-file-earmark-excel" aria-hidden="true"></i> Excel
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Incidencias --}}
        <div class="col-12">
            <div class="s6-card">
                <h2 class="s6-card-titulo"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i> Incidencias</h2>
                <p class="s6-card-sub">Incluye prioridad, técnico, canal, solución y horas de atención (OE3).</p>
                <form method="GET" action="{{ route('reportes.incidencias.excel') }}" class="row g-2 align-items-end">
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-1" for="inc-desde">Desde</label>
                        <input type="date" id="inc-desde" name="desde" value="{{ $filtrosIncidencias['desde'] }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-1" for="inc-hasta">Hasta</label>
                        <input type="date" id="inc-hasta" name="hasta" value="{{ $filtrosIncidencias['hasta'] }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-1" for="inc-estado">Estado</label>
                        <select id="inc-estado" name="estado" class="form-select form-select-sm">
                            <option value="">Todos</option>
                            @foreach ($opcionesIncidencias['estados'] as $e)
                                <option value="{{ $e['valor'] }}" @selected($filtrosIncidencias['estado'] === $e['valor'])>{{ $e['etiqueta'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-1" for="inc-prioridad">Prioridad</label>
                        <select id="inc-prioridad" name="prioridad" class="form-select form-select-sm">
                            <option value="">Todas</option>
                            @foreach ($opcionesIncidencias['prioridades'] as $p)
                                <option value="{{ $p['valor'] }}" @selected($filtrosIncidencias['prioridad'] === $p['valor'])>{{ $p['etiqueta'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-1" for="inc-categoria">Categoría</label>
                        <select id="inc-categoria" name="categoria" class="form-select form-select-sm">
                            <option value="">Todas</option>
                            @foreach ($opcionesIncidencias['categorias'] as $c)
                                <option value="{{ $c['valor'] }}" @selected($filtrosIncidencias['categoria'] === $c['valor'])>{{ $c['etiqueta'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-1" for="inc-canal">Canal</label>
                        <select id="inc-canal" name="canal" class="form-select form-select-sm">
                            <option value="">Todos</option>
                            @foreach ($opcionesIncidencias['canales'] as $c)
                                <option value="{{ $c['valor'] }}" @selected($filtrosIncidencias['canal'] === $c['valor'])>{{ $c['etiqueta'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label small mb-1" for="inc-tecnico">Técnico</label>
                        <select id="inc-tecnico" name="tecnico_id" class="form-select form-select-sm">
                            <option value="">Todos</option>
                            @foreach ($opcionesIncidencias['tecnicos'] as $t)
                                <option value="{{ $t->id }}" @selected($filtrosIncidencias['tecnico_id'] === (string) $t->id)>{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-auto ms-md-auto d-flex gap-2">
                        <button type="submit" formaction="{{ route('reportes.incidencias.pdf') }}" formtarget="_blank" class="btn btn-success btn-sm">
                            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> PDF
                        </button>
                        <button type="submit" formaction="{{ route('reportes.incidencias.excel') }}" class="btn btn-outline-success btn-sm">
                            <i class="bi bi-file-earmark-excel" aria-hidden="true"></i> Excel
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Ficha imprimible (observación de la Sprint Review del Sprint 4) --}}
        <div class="col-12 col-lg-7">
            <div class="s6-card">
                <h2 class="s6-card-titulo"><i class="bi bi-printer me-1" aria-hidden="true"></i> Ficha del dispositivo</h2>
                <p class="s6-card-sub">Datos generales, incidencias y bitácora de actividades listos para imprimir.</p>
                @if ($dispositivos->isEmpty())
                    <p class="s6-vacio mb-0">No hay dispositivos registrados.</p>
                @else
                    <form method="GET" action="#" class="row g-2 align-items-end" id="s6-form-ficha">
                        <div class="col-12 col-md-8">
                            <label class="form-label small mb-1" for="s6-ficha-id">Dispositivo</label>
                            <select id="s6-ficha-id" class="form-select form-select-sm" required>
                                @foreach ($dispositivos as $d)
                                    <option value="{{ route('reportes.ficha.pdf', ['dispositivo' => $d->id]) }}">
                                        {{ $d->codigo_mostrar ?? ('#'.$d->id) }} — {{ trim(($d->tipo ?? '').' '.($d->marca ?? '').' '.($d->modelo ?? '')) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <button type="submit" class="btn btn-success btn-sm w-100"><i class="bi bi-printer" aria-hidden="true"></i> Imprimir ficha</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="s6-card">
                <h2 class="s6-card-titulo"><i class="bi bi-graph-up-arrow me-1" aria-hidden="true"></i> Reporte de indicadores</h2>
                <p class="s6-card-sub">Resumen para la Dirección con los indicadores de los objetivos (OE2, OE3, OE5 y OE6).</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('indicadores.pdf') }}" target="_blank" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> PDF de todo el registro</a>
                    <a href="{{ route('indicadores.pdf', ['rango' => 'mes']) }}" target="_blank" class="btn btn-outline-success btn-sm">Este mes</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        var f = document.getElementById('s6-form-ficha');
        if (!f) { return; }
        f.addEventListener('submit', function (e) {
            e.preventDefault();
            var url = document.getElementById('s6-ficha-id').value;
            if (url) { window.open(url, '_blank'); }
        });
    })();
</script>
@endsection
