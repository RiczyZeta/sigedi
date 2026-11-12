<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $tituloReporte ?? 'Reporte' }} · SIGEDI</title>
    <style>
        @page { margin: 120px 30px 54px 30px; }
        body { font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif; font-size: 9px; color: #1d2320; margin: 0; }
        .cab { position: fixed; top: -102px; left: 0; right: 0; height: 92px; }
        .pie { position: fixed; bottom: -38px; left: 0; right: 0; height: 22px; font-size: 7.5px; color: #6b706c; border-top: 1px solid #d5ddd8; padding-top: 4px; }
        .pie .pagina:after { content: "Página " counter(page); }
        main { display: block; }
        table { border-collapse: collapse; }
        .cab-tabla { width: 100%; }
        .cab-tabla td { vertical-align: middle; }
        .inst { font-size: 11px; font-weight: bold; color: #0f4d2c; text-transform: uppercase; }
        .area { font-size: 8.5px; color: #52514e; margin-top: 1px; }
        h1 { font-size: 13.5px; margin: 5px 0 0; color: #1d2320; }
        .meta { font-size: 7.5px; color: #52514e; text-align: right; line-height: 1.45; }
        .franja-a { height: 3px; background: #f2c200; margin-top: 6px; }
        .franja-r { height: 2px; background: #c62828; }
        h2 { font-size: 10.5px; color: #0f4d2c; margin: 12px 0 5px; padding-bottom: 3px; border-bottom: 1px solid #d5ddd8; }
        .datos { width: 100%; }
        .datos th { background: #1d7a46; color: #ffffff; font-size: 7.5px; text-transform: uppercase; text-align: left; padding: 5px 4px; }
        .datos td { border-bottom: 1px solid #e3e8e5; padding: 4px; vertical-align: top; }
        .datos tr.par td { background: #f4f8f5; }
        .datos thead { display: table-header-group; }
        .datos tr { page-break-inside: avoid; }
        .num, .datos th.num { text-align: right; white-space: nowrap; }
        .b { padding: 1px 4px; border-radius: 3px; font-size: 7.5px; font-weight: bold; white-space: nowrap; }
        .resumen { width: 100%; margin: 2px 0 8px; }
        .resumen td { border: 1px solid #e3e8e5; padding: 6px 8px; width: 25%; vertical-align: top; }
        .resumen .valor { font-size: 15px; font-weight: bold; color: #1d2320; }
        .resumen .etiqueta { font-size: 7.5px; color: #52514e; }
        .nota { font-size: 7.5px; color: #6b706c; margin: 4px 0 0; }
        .vacio { color: #6b706c; padding: 8px 0; }
        .firma { width: 100%; margin-top: 46px; }
        .firma td { width: 50%; text-align: center; font-size: 8px; color: #52514e; padding: 0 30px; }
        .firma .linea { border-top: 1px solid #52514e; padding-top: 4px; }
        .barra-pista { width: 100%; height: 8px; background: #eef2ef; }
        .barra { height: 8px; background: #1d7a46; }
        @if (! empty($modoImpresion))
            @page { size: A4 {{ ($orientacion ?? 'landscape') === 'portrait' ? 'portrait' : 'landscape' }}; margin: 12mm; }
            body { font-size: 11px; }
            .cab, .pie { position: static; height: auto; }
            .pie { margin-top: 14px; }
            .pie .pagina:after { content: ""; }
            .imprimir { font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; background: #e9f5ee; border: 1px solid #b7dcc5; border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; font-size: 13px; }
            .imprimir button { background: #1d7a46; color: #fff; border: 0; border-radius: 6px; padding: 6px 14px; font-size: 13px; cursor: pointer; margin-left: 8px; }
            @media print { .imprimir { display: none; } }
        @endif
    </style>
</head>
<body>
    @if (! empty($modoImpresion))
        <div class="imprimir">
            Versión imprimible del reporte. Use <strong>Ctrl + P</strong> y elija <em>Guardar como PDF</em>.
            <button type="button" onclick="window.print()">Imprimir / Guardar como PDF</button>
        </div>
    @endif

    <div class="cab">
        <table class="cab-tabla">
            <tr>
                @if (! empty($logoPdf))
                    <td style="width: 62px;"><img src="{{ $logoPdf }}" alt="Escudo" style="height: 56px;"></td>
                @endif
                <td>
                    <div class="inst">{{ config('sigedi.institucion.nombre') }}</div>
                    <div class="area">{{ config('sigedi.institucion.area') }} · SIGEDI · {{ config('sigedi.institucion.ciudad') }}</div>
                    <h1>{{ $tituloReporte ?? 'Reporte' }}</h1>
                </td>
                <td class="meta" style="width: 220px;">
                    Generado: {{ $generadoEn ?? now()->format('d/m/Y H:i') }}<br>
                    @if (! empty($usuarioReporte))
                        Por: {{ $usuarioReporte }}<br>
                    @endif
                    @if (! empty($filtrosTexto))
                        {{ $filtrosTexto }}
                    @endif
                </td>
            </tr>
        </table>
        <div class="franja-a"></div>
        <div class="franja-r"></div>
    </div>

    @if (empty($modoImpresion))
    <div class="pie">
        <table style="width: 100%;">
            <tr>
                <td>SIGEDI · Sistema web con asistente virtual de IA en WhatsApp · {{ config('sigedi.institucion.nombre') }}</td>
                <td style="text-align: right;"><span class="pagina"></span></td>
            </tr>
        </table>
    </div>
    @endif

    <main>
        @yield('cuerpo')
    </main>

    @if (! empty($modoImpresion))
    <div class="pie">
        <table style="width: 100%;">
            <tr>
                <td>SIGEDI · Sistema web con asistente virtual de IA en WhatsApp · {{ config('sigedi.institucion.nombre') }}</td>
                <td style="text-align: right;"><span class="pagina"></span></td>
            </tr>
        </table>
    </div>
    @endif
</body>
</html>
