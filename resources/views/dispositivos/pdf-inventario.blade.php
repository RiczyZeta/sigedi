<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Inventario de dispositivos · SIGEDI</title>
    {{-- Sprint 6 · HU08. Solo CSS 2.1: dompdf no admite flex, grid ni variables CSS. --}}
    <style>
        @page { margin: 28px 30px 52px 30px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.5px; color: #1d2b22; }
        table { border-collapse: collapse; width: 100%; }

        .cabecera td { vertical-align: middle; }
        .cabecera .logo { width: 60px; }
        .cabecera img { width: 52px; height: 52px; }
        .institucion { font-size: 8px; color: #046a33; font-weight: bold; text-transform: uppercase; }
        .titulo { font-size: 15px; font-weight: bold; color: #053d22; margin: 2px 0; }
        .subtitulo { font-size: 8.5px; color: #555555; }
        .emision { text-align: right; font-size: 8px; color: #333333; line-height: 1.5; }
        .linea { border-top: 3px solid #046a33; border-bottom: 1px solid #c9a55c; height: 2px; margin: 8px 0 10px 0; }

        .criterios { margin-bottom: 8px; font-size: 8.5px; }
        .criterios b { color: #053d22; }

        .resumen td { width: 20%; text-align: center; padding: 6px 4px; border: 1px solid #cfd8d1; background: #f7faf7; }
        .resumen .n { font-size: 15px; font-weight: bold; }
        .resumen .t { font-size: 7.5px; color: #555555; text-transform: uppercase; }

        .inventario { margin-top: 10px; }
        .inventario th { background: #046a33; color: #ffffff; font-size: 8px; text-align: left; padding: 5px 4px; border: 1px solid #046a33; }
        .inventario td { padding: 4px; border: 1px solid #cfd8d1; vertical-align: top; }
        .inventario tr.par td { background: #f4f8f4; }
        .inventario thead { display: table-header-group; }
        .inventario tr { page-break-inside: avoid; }
        .centro { text-align: center; }
        .vacio { text-align: center; padding: 18px; color: #666666; font-style: italic; }

        .operativo { color: #198754; font-weight: bold; }
        .en_mantenimiento { color: #b58100; font-weight: bold; }
        .inoperativo { color: #d7262b; font-weight: bold; }
        .de_baja { color: #6c757d; font-weight: bold; }

        .firmas { margin-top: 38px; page-break-inside: avoid; }
        .firmas td { width: 33%; text-align: center; padding-top: 4px; font-size: 8px; }
        .firmas .raya { border-top: 1px solid #333333; width: 70%; margin: 0 auto 3px auto; }
    </style>
</head>
<body>

<table class="cabecera">
    <tr>
        <td class="logo">
            @if($insignia)<img src="{{ $insignia }}" alt="">@endif
        </td>
        <td>
            <div class="institucion">I.E. INA 54 – Tambogrande · Área de Cómputo/TI</div>
            <div class="titulo">Inventario de dispositivos tecnológicos</div>
            <div class="subtitulo">SIGEDI · Sistema de Gestión de Dispositivos e Incidencias</div>
        </td>
        <td class="emision">
            <b>Fecha de emisión:</b> {{ $emitido->format('d/m/Y H:i') }}<br>
            <b>Emitido por:</b> {{ $usuario->name }}<br>
            <b>Rol:</b> {{ $usuario->role->nombre }}
        </td>
    </tr>
</table>
<div class="linea"></div>

<div class="criterios">
    @if(count($criterios))
        <b>Filtros aplicados:</b>
        @foreach($criterios as $etiqueta => $valor)
            {{ $etiqueta }}: «{{ $valor }}»@if(! $loop->last) · @endif
        @endforeach
    @else
        <b>Alcance:</b> inventario completo (sin filtros).
    @endif
</div>

<table class="resumen">
    <tr>
        <td><div class="n">{{ $total }}</div><div class="t">Total de dispositivos</div></td>
        @foreach(\App\Models\Dispositivo::ETIQUETAS as $valor => $etiqueta)
            <td><div class="n {{ $valor }}">{{ $porEstado[$valor] }}</div><div class="t">{{ $etiqueta }}</div></td>
        @endforeach
    </tr>
</table>

<table class="inventario">
    <thead>
    <tr>
        <th class="centro" style="width: 3%;">N.º</th>
        @if($conCodigoInterno)
            <th style="width: 8%;">Código</th>
        @endif
        <th style="width: 10%;">Cód. patrimonial</th>
        <th style="width: 10%;">Tipo</th>
        <th style="width: 15%;">Marca / Modelo</th>
        <th style="width: 11%;">Serie</th>
        <th style="width: 16%;">Ubicación</th>
        <th style="width: 15%;">Responsable</th>
        <th style="width: 10%;">Estado</th>
    </tr>
    </thead>
    <tbody>
    @forelse($dispositivos as $d)
        <tr class="{{ $loop->even ? 'par' : '' }}">
            <td class="centro">{{ $loop->iteration }}</td>
            @if($conCodigoInterno)
                <td><b>{{ $d->codigo }}</b></td>
            @endif
            <td>{{ $d->codigo_patrimonial ?: '—' }}</td>
            <td>{{ $d->tipo }}</td>
            <td>{{ trim(($d->marca ?? '').' '.($d->modelo ?? '')) ?: '—' }}</td>
            <td>{{ $d->serie ?: '—' }}</td>
            <td>{{ $d->ubicacion?->nombre ?? '—' }}</td>
            <td>{{ $d->responsable?->name ?? '—' }}</td>
            <td class="{{ $d->estado }}">● {{ $d->etiquetaEstado() }}</td>
        </tr>
    @empty
        <tr><td colspan="{{ $conCodigoInterno ? 9 : 8 }}" class="vacio">No hay dispositivos registrados con los criterios indicados.</td></tr>
    @endforelse
    </tbody>
</table>

<table class="firmas">
    <tr>
        <td><div class="raya"></div>Elaborado por<br>{{ $usuario->name }}</td>
        <td></td>
        <td><div class="raya"></div>V.° B.° Jefe de Talleres</td>
    </tr>
</table>

</body>
</html>
