@extends('sprint6.reportes.pdf.layout')

@section('cuerpo')
@php
    $C = \App\Support\Sprint6\Catalogo::class;
    $F = \App\Support\Sprint6\Formato::class;
    $d = $dispositivo;
    [$fondo, $texto] = $C::hexEstadoDispositivo($d->estado ?? null);
@endphp

<table style="width: 100%; margin-bottom: 6px;">
    <tr>
        <td style="font-size: 16px; font-weight: bold;">{{ $d->codigo_mostrar ?? '—' }}</td>
        <td style="text-align: right;"><span class="b" style="background: {{ $fondo }}; color: {{ $texto }}; font-size: 9px;">{{ $C::etiquetaEstadoDispositivo($d->estado ?? null) }}</span></td>
    </tr>
</table>

<h2>Datos generales</h2>
<table class="datos">
    <tbody>
        <tr><td style="width: 26%;"><strong>Tipo</strong></td><td>{{ $d->tipo ?? '—' }}</td></tr>
        <tr class="par"><td><strong>Marca / modelo</strong></td><td>{{ trim(($d->marca ?? '').' '.($d->modelo ?? '')) ?: '—' }}</td></tr>
        <tr><td><strong>N.° de serie</strong></td><td>{{ ($d->serie ?? '') ?: 'Sin serie' }}</td></tr>
        <tr class="par"><td><strong>Código patrimonial</strong></td><td>{{ ($d->codigo_patrimonial ?? '') ?: 'No tiene' }}</td></tr>
        <tr><td><strong>Características</strong></td><td>{{ ($d->caracteristicas ?? '') ?: '—' }}</td></tr>
        <tr class="par"><td><strong>Ubicación</strong></td><td>{{ $d->ubicacion_nombre ?? '—' }}</td></tr>
        <tr><td><strong>Responsable</strong></td><td>{{ $d->responsable_nombre ?? '—' }}</td></tr>
        <tr class="par"><td><strong>Registrado</strong></td><td>{{ $F::fecha($d->created_at ?? null) }}</td></tr>
    </tbody>
</table>

<table class="resumen" style="margin-top: 10px;">
    <tr>
        <td><div class="valor">{{ $resumen['incidencias'] }}</div><div class="etiqueta">Incidencias</div></td>
        <td><div class="valor">{{ $resumen['abiertas'] }}</div><div class="etiqueta">Abiertas</div></td>
        <td><div class="valor">{{ $resumen['mantenimientos'] }}</div><div class="etiqueta">Mantenimientos registrados</div></td>
        <td><div class="valor" style="font-size: 11px;">{{ $F::fechaActividad($resumen['ultima_actividad']) }}</div><div class="etiqueta">Última actividad</div></td>
    </tr>
</table>

<h2>Incidencias del dispositivo</h2>
@if ($incidencias->isEmpty())
    <p class="vacio">El dispositivo no registra incidencias.</p>
@else
    <table class="datos">
        <thead>
            <tr><th>Código</th><th>Registrada</th><th>Categoría</th><th>Prioridad</th><th>Estado</th><th>Técnico</th><th>Solución</th></tr>
        </thead>
        <tbody>
            @foreach ($incidencias as $i)
                @php
                    [$fp, $tp] = $C::hexPrioridad($i->prioridad ?? null);
                    [$fe, $te] = $C::hexEstadoIncidencia($i->estado ?? null);
                @endphp
                <tr class="{{ $loop->even ? 'par' : '' }}">
                    <td><strong>{{ $i->codigo ?? '—' }}</strong></td>
                    <td>{{ $F::fecha($i->created_at ?? null) }}</td>
                    <td>{{ $C::humanizar($i->categoria ?? '') }}</td>
                    <td><span class="b" style="background: {{ $fp }}; color: {{ $tp }};">{{ $C::etiquetaPrioridad($i->prioridad ?? null) }}</span></td>
                    <td><span class="b" style="background: {{ $fe }}; color: {{ $te }};">{{ $C::etiquetaEstadoIncidencia($i->estado ?? null) }}</span></td>
                    <td>{{ $i->tecnico_nombre ?? 'Sin asignar' }}</td>
                    <td>{{ \Illuminate\Support\Str::limit((string) ($i->solucion ?? ''), 120) ?: '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>Bitácora de actividades</h2>
@if ($bitacora->isEmpty())
    <p class="vacio">No hay actividades registradas.</p>
@else
    <table class="datos">
        <thead>
            <tr><th style="width: 13%;">Fecha</th><th style="width: 16%;">Acción</th><th style="width: 8%;">Tipo</th><th>Descripción</th><th style="width: 15%;">Usuario</th></tr>
        </thead>
        <tbody>
            @foreach ($bitacora as $b)
                <tr class="{{ $loop->even ? 'par' : '' }}">
                    <td>{{ $F::fechaActividad($b->fecha_actividad ?? null) }}</td>
                    <td>
                        {{ $b->accion ?? '—' }}
                        @if (! empty($b->incidencia_codigo))
                            <br><span style="color: #52514e;">{{ $b->incidencia_codigo }}</span>
                        @endif
                    </td>
                    <td>{{ $C::humanizar($b->tipo ?? '') }}</td>
                    <td>{{ $b->descripcion ?? '' }}</td>
                    <td>{{ $b->usuario_nombre ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<table class="firma">
    <tr>
        <td><div class="linea">Técnico responsable</div></td>
        <td><div class="linea">Jefe de Talleres · {{ config('sigedi.institucion.area') }}</div></td>
    </tr>
</table>
@endsection
