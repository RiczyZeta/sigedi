<?php

namespace App\Services;

use App\Models\Dispositivo;
use App\Models\Ubicacion;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Sprint 5/6 - HU08: exportación del inventario de dispositivos en PDF.
 *
 * Reutiliza los mismos filtros del listado (HU07), de modo que el documento impreso
 * contiene exactamente lo que el administrador ve en pantalla (o todo el inventario si no filtra).
 */
class InventarioPdf
{
    /** Filtros que acepta el listado de dispositivos (HU07). */
    private const FILTROS = ['q', 'tipo', 'ubicacion_id', 'estado'];

    /**
     * Reúne los datos que muestra el documento.
     *
     * @param  array<string, mixed>  $filtros  Parámetros de la URL (se ignora todo lo que no sea un filtro válido).
     */
    public function datos(array $filtros, User $usuario): array
    {
        $filtros = $this->limpiarFiltros($filtros);

        // HU24: todo dispositivo tiene código interno (DIS-NNNN); el patrimonial es opcional.
        $conCodigoInterno = true;

        $dispositivos = Dispositivo::with(['ubicacion', 'responsable'])
            ->filtrar($filtros)
            ->orderBy('codigo')
            ->orderBy('id')
            ->get();

        $porEstado = [];
        foreach (Dispositivo::ETIQUETAS as $valor => $etiqueta) {
            $porEstado[$valor] = $dispositivos->where('estado', $valor)->count();
        }

        return [
            'dispositivos' => $dispositivos,
            'total' => $dispositivos->count(),
            'porEstado' => $porEstado,
            'criterios' => $this->describirCriterios($filtros),
            'conCodigoInterno' => $conCodigoInterno,
            'emitido' => Carbon::now(),
            'usuario' => $usuario,
            'insignia' => $this->insignia(),
        ];
    }

    /** Genera el PDF (A4 horizontal, con numeración de páginas) y devuelve su contenido binario. */
    public function generar(array $datos): string
    {
        $opciones = new Options();
        $opciones->set('defaultFont', 'DejaVu Sans');
        $opciones->set('isRemoteEnabled', false);   // el documento no descarga nada de internet
        $opciones->set('isPhpEnabled', false);

        $dompdf = new Dompdf($opciones);
        $dompdf->loadHtml(view('dispositivos.pdf-inventario', $datos)->render(), 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        // Pie de página con la fecha de emisión y «Página X de Y».
        $lienzo = $dompdf->getCanvas();
        $metricas = $dompdf->getFontMetrics();
        $fuente = $metricas->getFont('DejaVu Sans') ?? $metricas->getFont('helvetica');
        $color = [0.35, 0.35, 0.35];
        $y = $lienzo->get_height() - 26;

        $lienzo->page_text(
            30, $y,
            'SIGEDI · Inventario de dispositivos · Emitido el '.$datos['emitido']->format('d/m/Y H:i'),
            $fuente, 7.5, $color
        );
        $lienzo->page_text($lienzo->get_width() - 100, $y, 'Página {PAGE_NUM} de {PAGE_COUNT}', $fuente, 7.5, $color);

        return $dompdf->output();
    }

    /** Nombre del archivo descargado, p. ej. inventario-dispositivos-20261105-0930.pdf */
    public function nombreArchivo(Carbon $emitido): string
    {
        return 'inventario-dispositivos-'.$emitido->format('Ymd-Hi').'.pdf';
    }

    /** Conserva solo los filtros conocidos y descarta valores que no sean texto simple (p. ej. q[]=x). */
    private function limpiarFiltros(array $filtros): array
    {
        $filtros = array_filter(Arr::only($filtros, self::FILTROS), 'is_scalar');

        return array_map(fn ($valor) => mb_substr(trim((string) $valor), 0, 100), $filtros);
    }

    /** Texto legible de los filtros aplicados, para dejarlo escrito en el documento. */
    private function describirCriterios(array $filtros): array
    {
        $criterios = [];

        if (filled($filtros['q'] ?? null)) {
            $criterios['Búsqueda'] = $filtros['q'];
        }
        if (filled($filtros['tipo'] ?? null)) {
            $criterios['Tipo'] = $filtros['tipo'];
        }
        if (filled($filtros['ubicacion_id'] ?? null)) {
            $ubicacion = Ubicacion::find((int) $filtros['ubicacion_id']);
            if ($ubicacion) {
                $criterios['Ubicación'] = $ubicacion->nombre;
            }
        }
        if (array_key_exists($filtros['estado'] ?? '', Dispositivo::ETIQUETAS)) {
            $criterios['Estado'] = Dispositivo::ETIQUETAS[$filtros['estado']];
        }

        return $criterios;
    }

    /** Escudo de la I.E. en base64 (dompdf lee mejor las imágenes incrustadas que las rutas del disco). */
    private function insignia(): ?string
    {
        $ruta = public_path('img/insignia-256.png');

        return is_file($ruta) ? 'data:image/png;base64,'.base64_encode(file_get_contents($ruta)) : null;
    }
}
