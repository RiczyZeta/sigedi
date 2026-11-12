@extends('sprint6.reportes.pdf.layout')

@section('cuerpo')
@php
    $F = \App\Support\Sprint6\Formato::class;
    $r = $datos['resumen'];
    $o = $datos['objetivos'];
    $totalDispositivos = max(1, collect($datos['dispositivos_estado'])->sum('total'));
@endphp

<table class="resumen">
    <tr>
        <td><div class="valor">{{ $F::horas($r['tiempo_atencion_h']) }}</div><div class="etiqueta">Tiempo promedio de atención ({{ $r['tiempo_atencion_n'] }} cerradas)</div></td>
        <td><div class="valor">{{ $r['abiertas'] }}</div><div class="etiqueta">Incidencias abiertas ({{ $r['criticas_abiertas'] }} críticas)</div></td>
        <td><div class="valor">{{ $r['registradas_periodo'] }}</div><div class="etiqueta">Registradas en el periodo ({{ $r['whatsapp_periodo'] }} por WhatsApp)</div></td>
        <td><div class="valor">{{ $r['dispositivos_total'] }}</div><div class="etiqueta">Dispositivos ({{ $F::porcentaje($r['dispositivos_operativos_pct'], 0) }} operativos)</div></td>
    </tr>
</table>

@php
    $bloques = [
        'Dispositivos por estado' => collect($datos['dispositivos_estado'])->map(fn ($e) => ['etiqueta' => $e['etiqueta'], 'total' => $e['total']])->all(),
        'Incidencias por estado' => $datos['incidencias_estado'],
        'Incidencias por categoría' => $datos['incidencias_categoria'],
        'Incidencias por prioridad' => $datos['incidencias_prioridad'],
    ];
@endphp

@foreach ($bloques as $titulo => $items)
    @php
        $maximo = max(1, (int) collect($items)->max('total'));
        $suma = (int) collect($items)->sum('total');
    @endphp
    <h2>{{ $titulo }}</h2>
    @if ($suma === 0)
        <p class="vacio">Sin registros en el periodo.</p>
    @else
        <table class="datos">
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td style="width: 28%;">{{ $item['etiqueta'] }}</td>
                        <td style="width: 52%;">
                            <div class="barra-pista"><div class="barra" style="width: {{ $item['total'] > 0 ? max(1.5, round($item['total'] * 100 / $maximo, 1)) : 0 }}%;"></div></div>
                        </td>
                        <td class="num" style="width: 10%;"><strong>{{ $item['total'] }}</strong></td>
                        <td class="num" style="width: 10%;">{{ $F::porcentaje($item['total'] * 100 / $suma, 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endforeach

<h2>Tiempo de atención por prioridad</h2>
<table class="datos">
    <thead><tr><th>Prioridad</th><th class="num">Cerradas</th><th class="num">Promedio</th></tr></thead>
    <tbody>
        @foreach ($datos['tiempos']['por_prioridad'] as $p)
            <tr class="{{ $loop->even ? 'par' : '' }}">
                <td>{{ $p['etiqueta'] }}</td>
                <td class="num">{{ $p['cantidad'] }}</td>
                <td class="num">{{ $F::horas($p['promedio']) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<h2>Incidencias registradas y cerradas por mes</h2>
<table class="datos">
    <thead><tr><th>Mes</th><th class="num">Registradas</th><th class="num">Cerradas</th></tr></thead>
    <tbody>
        @foreach ($datos['tendencia'] as $m)
            <tr class="{{ $loop->even ? 'par' : '' }}"><td>{{ $m['etiqueta'] }}</td><td class="num">{{ $m['registradas'] }}</td><td class="num">{{ $m['cerradas'] }}</td></tr>
        @endforeach
    </tbody>
</table>

<h2>Indicadores de los objetivos específicos</h2>
<table class="datos">
    <thead><tr><th style="width: 8%;">OE</th><th>Indicador</th><th class="num" style="width: 22%;">Resultado</th></tr></thead>
    <tbody>
        <tr><td><strong>OE2</strong></td><td>Dispositivos en uso registrados con datos completos</td><td class="num">{{ $F::porcentaje($o['oe2']['porcentaje']) }} ({{ $o['oe2']['completos'] }} de {{ $o['oe2']['en_uso'] }})</td></tr>
        <tr class="par"><td><strong>OE3</strong></td><td>Tiempo promedio de atención de incidencias</td><td class="num">{{ $F::horasDetalle($o['oe3']['promedio']) }}</td></tr>
        <tr><td><strong>OE5</strong></td><td>Reportes por WhatsApp · consultas a la base de conocimiento · avisos enviados</td><td class="num">{{ $o['oe5']['reportes_whatsapp'] }} · {{ $o['oe5']['consultas_faq'] }} · {{ $o['oe5']['notificaciones']['enviadas'] }}/{{ $o['oe5']['notificaciones']['total'] }}</td></tr>
        <tr class="par"><td><strong>OE6</strong></td><td>Actividades registradas en la bitácora (automáticas · manuales)</td><td class="num">{{ $o['oe6']['total'] }} ({{ $o['oe6']['automaticas'] }} · {{ $o['oe6']['manuales'] }})</td></tr>
    </tbody>
</table>

@if (! empty($datos['carga_tecnicos']))
    <h2>Carga de trabajo por técnico</h2>
    <table class="datos">
        <thead><tr><th>Técnico</th><th class="num">Abiertas</th><th class="num">Cerradas en el periodo</th><th class="num">Tiempo promedio</th></tr></thead>
        <tbody>
            @foreach ($datos['carga_tecnicos'] as $t)
                <tr class="{{ $loop->even ? 'par' : '' }}"><td>{{ $t['nombre'] }}</td><td class="num">{{ $t['abiertas'] }}</td><td class="num">{{ $t['cerradas'] }}</td><td class="num">{{ $F::horas($t['promedio']) }}</td></tr>
            @endforeach
        </tbody>
    </table>
@endif

<p class="nota">Indicadores calculados automáticamente desde la base de datos de SIGEDI (HU23). Periodo: {{ $periodo->descripcion() }}.</p>
@endsection
