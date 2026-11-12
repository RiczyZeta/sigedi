@extends('sprint6.reportes.pdf.layout')

@section('cuerpo')
@php
    $C = \App\Support\Sprint6\Catalogo::class;
    $F = \App\Support\Sprint6\Formato::class;
    $horas = [];
    foreach ($incidencias as $i) {
        $h = \App\Services\Sprint6\Indicadores::horasEntre($i->created_at ?? null, $i->fecha_cierre ?? null);
        if ($h !== null) {
            $horas[] = $h;
        }
    }
    $abiertas = $incidencias->filter(fn ($i) => $C::incidenciaAbierta($i->estado ?? null))->count();
    $whatsapp = $incidencias->filter(fn ($i) => $C::esWhatsApp($i->canal ?? null))->count();
@endphp

<table class="resumen">
    <tr>
        <td><div class="valor">{{ $incidencias->count() }}</div><div class="etiqueta">Incidencias en el reporte</div></td>
        <td><div class="valor">{{ $abiertas }}</div><div class="etiqueta">Abiertas (sin resolver)</div></td>
        <td><div class="valor">{{ $F::horas($horas ? array_sum($horas) / count($horas) : null) }}</div><div class="etiqueta">Tiempo promedio de atención ({{ count($horas) }} cerradas)</div></td>
        <td><div class="valor">{{ $whatsapp }}</div><div class="etiqueta">Reportadas por WhatsApp</div></td>
    </tr>
</table>

@if ($incidencias->isEmpty())
    <p class="vacio">No hay incidencias con los filtros aplicados.</p>
@else
    <table class="datos">
        <thead>
            <tr>
                <th style="width: 9%;">Código</th>
                <th style="width: 8%;">Registrada</th>
                <th style="width: 11%;">Dispositivo</th>
                <th style="width: 8%;">Categoría</th>
                <th style="width: 20%;">Descripción</th>
                <th style="width: 6%;">Prioridad</th>
                <th style="width: 7%;">Estado</th>
                <th style="width: 6%;">Canal</th>
                <th style="width: 10%;">Solicitante</th>
                <th style="width: 9%;">Técnico</th>
                <th style="width: 6%;">Atención</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($incidencias as $i)
                @php
                    [$fp, $tp] = $C::hexPrioridad($i->prioridad ?? null);
                    [$fe, $te] = $C::hexEstadoIncidencia($i->estado ?? null);
                    $h = \App\Services\Sprint6\Indicadores::horasEntre($i->created_at ?? null, $i->fecha_cierre ?? null);
                @endphp
                <tr class="{{ $loop->even ? 'par' : '' }}">
                    <td><strong>{{ $i->codigo ?? '—' }}</strong></td>
                    <td>{{ $F::fecha($i->created_at ?? null) }}</td>
                    <td>{{ trim(($i->dispositivo_codigo ?? '').' '.($i->dispositivo_tipo ?? '')) ?: '—' }}</td>
                    <td>{{ $C::humanizar($i->categoria ?? '') }}</td>
                    <td>{{ \Illuminate\Support\Str::limit((string) ($i->descripcion ?? ''), 160) }}</td>
                    <td><span class="b" style="background: {{ $fp }}; color: {{ $tp }};">{{ $C::etiquetaPrioridad($i->prioridad ?? null) }}</span></td>
                    <td><span class="b" style="background: {{ $fe }}; color: {{ $te }};">{{ $C::etiquetaEstadoIncidencia($i->estado ?? null) }}</span></td>
                    <td>{{ $C::etiquetaCanal($i->canal ?? null) }}</td>
                    <td>{{ $i->solicitante_nombre ?? '—' }}</td>
                    <td>{{ $i->tecnico_nombre ?? 'Sin asignar' }}</td>
                    <td class="num">{{ $F::horas($h) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<p class="nota">Atención: tiempo desde el registro hasta el cierre (fórmula del OE3). Prioridad calculada con la matriz impacto × urgencia (ITIL 4).</p>
@endsection
