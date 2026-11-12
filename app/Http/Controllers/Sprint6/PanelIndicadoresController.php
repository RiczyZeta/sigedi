<?php

namespace App\Http\Controllers\Sprint6;

use App\Http\Controllers\Controller;
use App\Services\Sprint6\Indicadores;
use App\Support\Sprint6\GeneradorPdf;
use App\Support\Sprint6\Periodo;
use App\Support\Sprint6\RolSigedi;
use Illuminate\Http\Request;

/**
 * HU23 · Panel con indicadores de dispositivos e incidencias.
 */
class PanelIndicadoresController extends Controller
{
    public function __construct(protected Indicadores $indicadores)
    {
    }

    public function index(Request $request)
    {
        $periodo = Periodo::desdeSolicitud($request);

        return view('sprint6.indicadores.index', [
            'periodo' => $periodo,
            'datos' => $this->indicadores->calcular($periodo->desde, $periodo->hasta, RolSigedi::esAdministrador($request->user())),
            'esAdministrador' => RolSigedi::esAdministrador($request->user()),
            'pdfDisponible' => GeneradorPdf::disponible(),
        ]);
    }

    /** Reporte de indicadores para la Dirección (PDF). */
    public function pdf(Request $request)
    {
        $periodo = Periodo::desdeSolicitud($request);

        return GeneradorPdf::descargar('sprint6.reportes.pdf.indicadores', [
            'tituloReporte' => 'Reporte de indicadores de dispositivos e incidencias',
            'filtrosTexto' => 'Periodo: '.$periodo->descripcion(),
            'periodo' => $periodo,
            'datos' => $this->indicadores->calcular($periodo->desde, $periodo->hasta, true),
        ], 'indicadores_sigedi_'.now()->format('Y-m-d').'.pdf', 'portrait');
    }
}
