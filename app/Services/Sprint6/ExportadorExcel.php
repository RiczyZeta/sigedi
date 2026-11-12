<?php

namespace App\Services\Sprint6;

use App\Support\Sprint6\Catalogo;
use App\Support\Sprint6\Formato;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * HU08 · Exportación a Excel con encabezado institucional (PhpSpreadsheet 5,
 * la misma librería de la importación del Sprint 2).
 */
class ExportadorExcel
{
    private const VERDE = 'FF1D7A46';
    private const VERDE_OSCURO = 'FF0F4D2C';
    private const ZEBRA = 'FFF4F8F5';
    private const BORDE = 'FFD5DDD8';

    public const FILA_ENCABEZADO = 7;

    public function inventario(Collection $filas, string $filtros, string $usuario): Spreadsheet
    {
        $encabezados = ['Código', 'Cód. patrimonial', 'Tipo', 'Marca', 'Modelo', 'N.° de serie', 'Características', 'Ubicación', 'Responsable', 'Estado', 'Registrado'];
        $anchos = [12, 16, 16, 15, 20, 18, 42, 24, 24, 17, 17];

        $datos = $filas->map(fn ($d) => [
            (string) ($d->codigo_mostrar ?? ''),
            (string) ($d->codigo_patrimonial ?? ''),
            (string) ($d->tipo ?? ''),
            (string) ($d->marca ?? ''),
            (string) ($d->modelo ?? ''),
            (string) ($d->serie ?? ''),
            (string) ($d->caracteristicas ?? ''),
            (string) ($d->ubicacion_nombre ?? ''),
            (string) ($d->responsable_nombre ?? ''),
            Catalogo::etiquetaEstadoDispositivo($d->estado ?? null),
            Formato::fecha($d->created_at ?? null),
        ])->all();

        $libro = $this->libro('Inventario de dispositivos tecnológicos', $filtros, $usuario, 'Inventario', $encabezados, $datos, $anchos);
        $hoja = $libro->getSheet(0);

        // Color del estado (columna J), con texto: el color nunca va solo
        foreach ($filas->values() as $i => $d) {
            [$hex] = Catalogo::hexEstadoDispositivo($d->estado ?? null);
            $hoja->getStyle('J'.(self::FILA_ENCABEZADO + 1 + $i))->getFont()->setBold(true)->getColor()->setARGB('FF'.strtoupper(ltrim($hex === Catalogo::COLOR_ADVERTENCIA ? '#9a6700' : $hex, '#')));
        }
        $hoja->getStyle('G'.(self::FILA_ENCABEZADO + 1).':G'.(self::FILA_ENCABEZADO + max(1, count($datos))))->getAlignment()->setWrapText(true);

        // Hoja de resumen por estado y por tipo
        $porEstado = [];
        $porTipo = [];
        foreach ($filas as $d) {
            $e = Catalogo::etiquetaEstadoDispositivo($d->estado ?? null);
            $porEstado[$e] = ($porEstado[$e] ?? 0) + 1;
            $t = Catalogo::humanizar($d->tipo ?? 'Sin tipo');
            $porTipo[$t] = ($porTipo[$t] ?? 0) + 1;
        }
        arsort($porTipo);
        $this->hojaResumen($libro, 'Resumen', [
            'Dispositivos por estado' => $porEstado,
            'Dispositivos por tipo' => $porTipo,
        ], $filas->count());

        return $libro;
    }

    public function incidencias(Collection $filas, string $filtros, string $usuario): Spreadsheet
    {
        $encabezados = ['Código', 'Registrada', 'Dispositivo', 'Categoría', 'Descripción', 'Impacto', 'Urgencia', 'Prioridad', 'Estado', 'Canal', 'Solicitante', 'Técnico', 'Asignada', 'Cerrada', 'Horas de atención', 'Solución'];
        $anchos = [15, 17, 22, 14, 40, 10, 10, 11, 13, 11, 22, 22, 17, 17, 12, 40];

        $datos = $filas->map(function ($i) {
            $horas = Indicadores::horasEntre($i->created_at ?? null, $i->fecha_cierre ?? null);

            return [
                (string) ($i->codigo ?? ''),
                Formato::fecha($i->created_at ?? null),
                trim(($i->dispositivo_codigo ?? '').' '.($i->dispositivo_tipo ?? '')),
                Catalogo::humanizar($i->categoria ?? ''),
                (string) ($i->descripcion ?? ''),
                Catalogo::humanizar($i->impacto ?? ''),
                Catalogo::humanizar($i->urgencia ?? ''),
                Catalogo::etiquetaPrioridad($i->prioridad ?? null),
                Catalogo::etiquetaEstadoIncidencia($i->estado ?? null),
                Catalogo::etiquetaCanal($i->canal ?? null),
                (string) ($i->solicitante_nombre ?? ''),
                (string) ($i->tecnico_nombre ?? 'Sin asignar'),
                Formato::fecha($i->fecha_asignacion ?? null),
                Formato::fecha($i->fecha_cierre ?? null),
                $horas === null ? '' : round($horas, 1),
                (string) ($i->solucion ?? ''),
            ];
        })->all();

        $libro = $this->libro('Reporte de incidencias (ITIL 4)', $filtros, $usuario, 'Incidencias', $encabezados, $datos, $anchos);
        $hoja = $libro->getSheet(0);
        $ultima = self::FILA_ENCABEZADO + max(1, count($datos));
        $hoja->getStyle('E'.(self::FILA_ENCABEZADO + 1).':E'.$ultima)->getAlignment()->setWrapText(true);
        $hoja->getStyle('P'.(self::FILA_ENCABEZADO + 1).':P'.$ultima)->getAlignment()->setWrapText(true);
        $hoja->getStyle('O'.(self::FILA_ENCABEZADO + 1).':O'.$ultima)->getNumberFormat()->setFormatCode('0.0');

        $porEstado = [];
        $porCategoria = [];
        $horas = [];
        foreach ($filas as $i) {
            $e = Catalogo::etiquetaEstadoIncidencia($i->estado ?? null);
            $porEstado[$e] = ($porEstado[$e] ?? 0) + 1;
            $c = Catalogo::humanizar($i->categoria ?? 'Sin categoría');
            $porCategoria[$c] = ($porCategoria[$c] ?? 0) + 1;
            $h = Indicadores::horasEntre($i->created_at ?? null, $i->fecha_cierre ?? null);
            if ($h !== null) {
                $horas[] = $h;
            }
        }
        arsort($porCategoria);
        $this->hojaResumen($libro, 'Resumen', [
            'Incidencias por estado' => $porEstado,
            'Incidencias por categoría' => $porCategoria,
            'Tiempo de atención (OE3)' => [
                'Incidencias cerradas' => count($horas),
                'Promedio (horas)' => $horas ? round(array_sum($horas) / count($horas), 1) : '—',
            ],
        ], $filas->count());

        return $libro;
    }

    /**
     * @param  list<string>  $encabezados
     * @param  list<list<mixed>>  $datos
     * @param  list<int>  $anchos
     */
    protected function libro(string $titulo, string $filtros, string $usuario, string $nombreHoja, array $encabezados, array $datos, array $anchos): Spreadsheet
    {
        $libro = new Spreadsheet();
        $libro->getProperties()
            ->setCreator('SIGEDI')
            ->setTitle($titulo)
            ->setCompany((string) config('sigedi.institucion.nombre'));

        $hoja = $libro->getActiveSheet();
        $hoja->setTitle($nombreHoja);
        $ultimaCol = Coordinate::stringFromColumnIndex(count($encabezados));

        $this->encabezadoInstitucional($hoja, $ultimaCol, $titulo, $filtros, $usuario);

        $fila = self::FILA_ENCABEZADO;
        foreach ($encabezados as $i => $texto) {
            $hoja->setCellValue(Coordinate::stringFromColumnIndex($i + 1).$fila, $texto);
        }
        $hoja->getStyle("A{$fila}:{$ultimaCol}{$fila}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::VERDE]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::BORDE]]],
        ]);
        $hoja->getRowDimension($fila)->setRowHeight(24);

        foreach ($datos as $r => $valores) {
            $n = $fila + 1 + $r;
            foreach (array_values($valores) as $c => $valor) {
                $celda = Coordinate::stringFromColumnIndex($c + 1).$n;
                if (is_int($valor) || is_float($valor)) {
                    $hoja->setCellValue($celda, $valor);
                } else {
                    // Texto explícito: conserva ceros a la izquierda en series y códigos
                    $hoja->setCellValueExplicit($celda, (string) $valor, DataType::TYPE_STRING);
                }
            }
            if ($r % 2 === 1) {
                $hoja->getStyle("A{$n}:{$ultimaCol}{$n}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::ZEBRA);
            }
        }

        $ultimaFila = $fila + max(1, count($datos));
        if ($datos === []) {
            $hoja->setCellValue('A'.($fila + 1), 'No hay registros con los filtros aplicados.');
            $hoja->mergeCells('A'.($fila + 1).':'.$ultimaCol.($fila + 1));
        }

        $hoja->getStyle("A{$fila}:{$ultimaCol}{$ultimaFila}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB(self::BORDE);
        $hoja->getStyle('A'.($fila + 1).":{$ultimaCol}{$ultimaFila}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

        foreach ($anchos as $i => $ancho) {
            $hoja->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth($ancho);
        }

        if ($datos !== []) {
            $hoja->setAutoFilter("A{$fila}:{$ultimaCol}{$ultimaFila}");
        }
        $hoja->freezePane('A'.($fila + 1));

        $hoja->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $hoja->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($fila, $fila);

        return $libro;
    }

    protected function encabezadoInstitucional(Worksheet $hoja, string $ultimaCol, string $titulo, string $filtros, string $usuario): void
    {
        $lineas = [
            1 => [mb_strtoupper((string) config('sigedi.institucion.nombre'), 'UTF-8'), 14, true, self::VERDE_OSCURO],
            2 => [config('sigedi.institucion.area').' · SIGEDI · '.config('sigedi.institucion.ciudad'), 10, false, 'FF52514E'],
            3 => [$titulo, 13, true, 'FF1D2320'],
            4 => ['Filtros: '.$filtros, 9, false, 'FF52514E'],
            5 => ['Generado el '.now()->format('d/m/Y H:i').($usuario !== '' ? ' por '.$usuario : ''), 9, false, 'FF52514E'],
        ];

        foreach ($lineas as $fila => [$texto, $tam, $negrita, $color]) {
            $hoja->setCellValue('A'.$fila, $texto);
            $hoja->mergeCells("A{$fila}:{$ultimaCol}{$fila}");
            $hoja->getStyle('A'.$fila)->getFont()->setSize($tam)->setBold($negrita)->getColor()->setARGB($color);
        }

        $hoja->getStyle('A1:A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $hoja->getStyle("A5:{$ultimaCol}5")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setARGB(self::VERDE);
    }

    /** @param array<string, array<string, int|float|string>> $bloques */
    protected function hojaResumen(Spreadsheet $libro, string $titulo, array $bloques, int $total): void
    {
        $hoja = $libro->createSheet();
        $hoja->setTitle($titulo);
        $this->encabezadoInstitucional($hoja, 'C', 'Resumen del reporte', 'Total de registros: '.$total, '');

        $fila = self::FILA_ENCABEZADO;
        foreach ($bloques as $nombre => $valores) {
            $hoja->setCellValue('A'.$fila, $nombre);
            $hoja->setCellValue('B'.$fila, 'Cantidad');
            $hoja->setCellValue('C'.$fila, '%');
            $hoja->getStyle("A{$fila}:C{$fila}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::VERDE]],
            ]);
            $suma = array_sum(array_filter($valores, fn ($v) => is_int($v)));
            $fila++;
            foreach ($valores as $etiqueta => $valor) {
                $hoja->setCellValueExplicit('A'.$fila, (string) $etiqueta, DataType::TYPE_STRING);
                $hoja->setCellValue('B'.$fila, $valor);
                if (is_int($valor) && $suma > 0) {
                    $hoja->setCellValue('C'.$fila, round($valor * 100 / $suma, 1));
                }
                $fila++;
            }
            $fila++;
        }

        $hoja->getColumnDimension('A')->setWidth(34);
        $hoja->getColumnDimension('B')->setWidth(12);
        $hoja->getColumnDimension('C')->setWidth(10);
        $libro->setActiveSheetIndex(0);
    }

    public function descargar(Spreadsheet $libro, string $archivo): StreamedResponse
    {
        $escritor = new Xlsx($libro);

        return response()->streamDownload(function () use ($escritor, $libro) {
            $escritor->save('php://output');
            $libro->disconnectWorksheets();
        }, $archivo, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, no-store',
        ]);
    }
}
