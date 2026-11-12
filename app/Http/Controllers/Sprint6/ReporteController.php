<?php

namespace App\Http\Controllers\Sprint6;

use App\Http\Controllers\Controller;
use App\Services\Sprint6\ConsultaReportes;
use App\Services\Sprint6\ExportadorExcel;
use App\Support\Sprint6\GeneradorPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * HU08 · Exportar el inventario en PDF y Excel (respetando los filtros y con
 * encabezado institucional), más el reporte de incidencias y la impresión de
 * la ficha del dispositivo solicitada en la Sprint Review del Sprint 4.
 */
class ReporteController extends Controller
{
    public function __construct(
        protected ConsultaReportes $consulta,
        protected ExportadorExcel $excel,
    ) {
    }

    public function index(Request $request)
    {
        return view('sprint6.reportes.index', [
            'filtrosInventario' => $this->consulta->filtrosInventario($request),
            'filtrosIncidencias' => $this->consulta->filtrosIncidencias($request),
            'opcionesInventario' => $this->consulta->opcionesInventario(),
            'opcionesIncidencias' => $this->consulta->opcionesIncidencias(),
            'dispositivos' => $this->consulta->listaDispositivos(),
            'pdfDisponible' => GeneradorPdf::disponible(),
        ]);
    }

    public function inventarioExcel(Request $request)
    {
        $filtros = $this->consulta->filtrosInventario($request);
        $filas = $this->consulta->inventario($filtros);
        $this->registrar($request, 'inventario.xlsx', $filas->count());

        return $this->excel->descargar(
            $this->excel->inventario($filas, $this->consulta->describirFiltrosInventario($filtros), $this->nombreUsuario($request)),
            'inventario_sigedi_'.now()->format('Y-m-d_His').'.xlsx'
        );
    }

    public function inventarioPdf(Request $request)
    {
        $filtros = $this->consulta->filtrosInventario($request);
        $filas = $this->consulta->inventario($filtros);
        $this->registrar($request, 'inventario.pdf', $filas->count());

        return GeneradorPdf::descargar('sprint6.reportes.pdf.inventario', [
            'tituloReporte' => 'Inventario de dispositivos tecnológicos',
            'filtrosTexto' => $this->consulta->describirFiltrosInventario($filtros),
            'dispositivos' => $filas,
        ], 'inventario_sigedi_'.now()->format('Y-m-d_His').'.pdf', 'landscape');
    }

    public function incidenciasExcel(Request $request)
    {
        $filtros = $this->consulta->filtrosIncidencias($request);
        $filas = $this->consulta->incidencias($filtros);
        $this->registrar($request, 'incidencias.xlsx', $filas->count());

        return $this->excel->descargar(
            $this->excel->incidencias($filas, $this->consulta->describirFiltrosIncidencias($filtros), $this->nombreUsuario($request)),
            'incidencias_sigedi_'.now()->format('Y-m-d_His').'.xlsx'
        );
    }

    public function incidenciasPdf(Request $request)
    {
        $filtros = $this->consulta->filtrosIncidencias($request);
        $filas = $this->consulta->incidencias($filtros);
        $this->registrar($request, 'incidencias.pdf', $filas->count());

        return GeneradorPdf::descargar('sprint6.reportes.pdf.incidencias', [
            'tituloReporte' => 'Reporte de incidencias (ITIL 4)',
            'filtrosTexto' => $this->consulta->describirFiltrosIncidencias($filtros),
            'incidencias' => $filas,
        ], 'incidencias_sigedi_'.now()->format('Y-m-d_His').'.pdf', 'landscape');
    }

    public function fichaPdf(Request $request, int $dispositivo)
    {
        $ficha = $this->consulta->ficha($dispositivo);
        abort_if($ficha === null, 404, 'El dispositivo no existe.');

        $codigo = (string) ($ficha['dispositivo']->codigo_mostrar ?? $dispositivo);
        $this->registrar($request, 'ficha.pdf', 1);

        return GeneradorPdf::descargar('sprint6.reportes.pdf.ficha', [
            'tituloReporte' => 'Ficha del dispositivo '.$codigo,
            'filtrosTexto' => '',
        ] + $ficha, 'ficha_'.preg_replace('/[^A-Za-z0-9\-]+/', '_', $codigo).'.pdf', 'portrait');
    }

    protected function nombreUsuario(Request $request): string
    {
        return (string) ($request->user()->name ?? '');
    }

    protected function registrar(Request $request, string $reporte, int $registros): void
    {
        Log::info('SIGEDI: reporte generado', [
            'reporte' => $reporte,
            'registros' => $registros,
            'usuario_id' => $request->user()?->getAuthIdentifier(),
        ]);
    }
}
