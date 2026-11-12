@extends('sprint6.reportes.pdf.layout')

@section('cuerpo')
@php
    $C = \App\Support\Sprint6\Catalogo::class;
    $F = \App\Support\Sprint6\Formato::class;
    $conteo = [];
    foreach ($dispositivos as $d) {
        $fase = $C::faseDispositivo($d->estado ?? null);
        $conteo[$fase] = ($conteo[$fase] ?? 0) + 1;
    }
@endphp

<table class="resumen">
    <tr>
        <td><div class="valor">{{ $dispositivos->count() }}</div><div class="etiqueta">Dispositivos en el reporte</div></td>
        <td><div class="valor">{{ $conteo['operativo'] ?? 0 }}</div><div class="etiqueta">Operativos</div></td>
        <td><div class="valor">{{ ($conteo['mantenimiento'] ?? 0) + ($conteo['inoperativo'] ?? 0) }}</div><div class="etiqueta">En mantenimiento o inoperativos</div></td>
        <td><div class="valor">{{ $conteo['baja'] ?? 0 }}</div><div class="etiqueta">De baja</div></td>
    </tr>
</table>

@if ($dispositivos->isEmpty())
    <p class="vacio">No hay dispositivos con los filtros aplicados.</p>
@else
    <table class="datos">
        <thead>
            <tr>
                <th style="width: 7%;">Código</th>
                <th style="width: 9%;">Patrimonial</th>
                <th style="width: 10%;">Tipo</th>
                <th style="width: 15%;">Marca / modelo</th>
                <th style="width: 10%;">Serie</th>
                <th style="width: 18%;">Características</th>
                <th style="width: 11%;">Ubicación</th>
                <th style="width: 10%;">Responsable</th>
                <th style="width: 6%;">Estado</th>
                <th style="width: 6%;">Registro</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($dispositivos as $d)
                @php [$fondo, $texto] = $C::hexEstadoDispositivo($d->estado ?? null); @endphp
                <tr class="{{ $loop->even ? 'par' : '' }}">
                    <td><strong>{{ $d->codigo_mostrar ?? '—' }}</strong></td>
                    <td>{{ ($d->codigo_patrimonial ?? '') ?: '—' }}</td>
                    <td>{{ $d->tipo ?? '—' }}</td>
                    <td>{{ trim(($d->marca ?? '').' '.($d->modelo ?? '')) ?: '—' }}</td>
                    <td>{{ ($d->serie ?? '') ?: 'Sin serie' }}</td>
                    <td>{{ \Illuminate\Support\Str::limit((string) ($d->caracteristicas ?? ''), 140) ?: '—' }}</td>
                    <td>{{ $d->ubicacion_nombre ?? '—' }}</td>
                    <td>{{ $d->responsable_nombre ?? '—' }}</td>
                    <td><span class="b" style="background: {{ $fondo }}; color: {{ $texto }};">{{ $C::etiquetaEstadoDispositivo($d->estado ?? null) }}</span></td>
                    <td>{{ $F::fecha($d->created_at ?? null, 'd/m/Y') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<p class="nota">Código: código interno DIS-NNNN asignado por SIGEDI (HU24). El código patrimonial se muestra cuando el equipo lo tiene.</p>
@endsection
