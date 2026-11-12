<?php

namespace Tests\Feature\Sprint6;

use App\Support\Sprint6\GeneradorPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * HU08 · «La exportación respeta los filtros aplicados y genera un archivo PDF
 * o Excel con encabezado institucional.»
 */
class ExportacionReportesTest extends TestCase
{
    use DatosSigedi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararSprint6();
    }

    private function leerExcel(string $contenido): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $archivo = tempnam(sys_get_temp_dir(), 's6x').'.xlsx';
        file_put_contents($archivo, $contenido);
        $libro = IOFactory::load($archivo);
        @unlink($archivo);

        return $libro;
    }

    public function test_el_excel_del_inventario_respeta_el_filtro_de_estado_y_tiene_encabezado_institucional(): void
    {
        $operativo = $this->estadoDispositivo('operativo');
        $this->dispositivo(['estado' => $operativo, 'marca' => 'Epson', 'tipo' => 'Impresora']);
        $this->dispositivo(['estado' => $operativo, 'marca' => 'HP', 'tipo' => 'Impresora']);
        $this->dispositivo(['estado' => $this->estadoDispositivo('inoperativo'), 'marca' => 'Canon', 'tipo' => 'Impresora']);

        $respuesta = $this->actingAs($this->usuario('administrador'))
            ->get(route('reportes.inventario.excel', ['estado' => $operativo]));

        $respuesta->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $respuesta->headers->get('content-type'));

        $hoja = $this->leerExcel($respuesta->streamedContent())->getSheet(0);
        $this->assertStringContainsString('INA 54', (string) $hoja->getCell('A1')->getValue());
        $this->assertSame('Inventario de dispositivos tecnológicos', $hoja->getCell('A3')->getValue());

        $marcas = [];
        for ($fila = 8; $fila <= $hoja->getHighestRow(); $fila++) {
            $marcas[] = (string) $hoja->getCell('D'.$fila)->getValue();
        }
        sort($marcas);
        $this->assertSame(['Epson', 'HP'], $marcas);
    }

    public function test_la_busqueda_acepta_el_codigo_abreviado_dis(): void
    {
        $id = $this->dispositivo(['marca' => 'Ubiquiti']);
        $codigo = \Illuminate\Support\Facades\DB::table('dispositivos')->where('id', $id)->value('codigo');
        if (! $codigo) {
            $this->markTestSkipped('La tabla dispositivos no tiene la columna codigo (HU24).');
        }
        $this->dispositivo(['marca' => 'Otra']);
        $numero = (int) substr($codigo, 4);

        $respuesta = $this->actingAs($this->usuario('tecnico'))
            ->get(route('reportes.inventario.excel', ['q' => 'dis '.$numero]));

        $hoja = $this->leerExcel($respuesta->streamedContent())->getSheet(0);
        $this->assertSame($codigo, $hoja->getCell('A8')->getValue());
        $this->assertSame('', (string) $hoja->getCell('A9')->getValue());
    }

    public function test_el_excel_de_incidencias_incluye_las_horas_de_atencion(): void
    {
        $this->incidenciaCerrada(6, ['codigo' => 'INC-2026-777']);

        $respuesta = $this->actingAs($this->usuario('administrador'))->get(route('reportes.incidencias.excel'));

        $hoja = $this->leerExcel($respuesta->streamedContent())->getSheet(0);
        $this->assertSame('INC-2026-777', $hoja->getCell('A8')->getValue());
        $this->assertEqualsWithDelta(6.0, (float) $hoja->getCell('O8')->getValue(), 0.05);
    }

    public function test_el_pdf_del_inventario_y_la_ficha_del_dispositivo(): void
    {
        $id = $this->dispositivo();
        $this->incidencia(['dispositivo_id' => $id]);
        $admin = $this->usuario('administrador');

        $inventario = $this->actingAs($admin)->get(route('reportes.inventario.pdf'));
        $ficha = $this->actingAs($admin)->get(route('reportes.ficha.pdf', ['dispositivo' => $id]));

        $inventario->assertOk();
        $ficha->assertOk();

        if (GeneradorPdf::disponible()) {
            $this->assertStringContainsString('application/pdf', (string) $inventario->headers->get('content-type'));
            $this->assertStringContainsString('application/pdf', (string) $ficha->headers->get('content-type'));
        } else {
            $inventario->assertSee('Inventario de dispositivos tecnológicos');
            $ficha->assertSee('Bitácora de actividades');
        }
    }

    public function test_la_ficha_de_un_dispositivo_inexistente_devuelve_404(): void
    {
        $this->actingAs($this->usuario('administrador'))
            ->get(route('reportes.ficha.pdf', ['dispositivo' => 999999]))
            ->assertNotFound();
    }

    public function test_el_usuario_solicitante_no_puede_exportar(): void
    {
        $usuario = $this->usuario('usuario');

        $this->actingAs($usuario)->get(route('reportes.index'))->assertForbidden();
        $this->actingAs($usuario)->get(route('reportes.inventario.excel'))->assertForbidden();
        $this->actingAs($usuario)->get(route('reportes.inventario.pdf'))->assertForbidden();
    }

    public function test_la_pantalla_de_reportes_carga_para_el_tecnico(): void
    {
        $this->dispositivo();

        $this->actingAs($this->usuario('tecnico'))
            ->get(route('reportes.index'))
            ->assertOk()
            ->assertSee('Inventario de dispositivos (HU08)')
            ->assertSee('Ficha del dispositivo');
    }
}
