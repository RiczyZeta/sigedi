<?php

namespace Tests\Feature;

use App\Models\Dispositivo;
use App\Models\Role;
use App\Models\Ubicacion;
use App\Services\ImportadorDispositivos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/**
 * HU24 - Código interno automático del dispositivo (Sprint 5).
 */
class CodigoInternoDispositivoTest extends TestCase
{
    use RefreshDatabase, CreaUsuarios;

    private Ubicacion $taller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->taller = Ubicacion::create(['nombre' => 'Taller de Computación']);
    }

    private function datos(array $extra = []): array
    {
        return array_merge([
            'tipo' => 'Computadora', 'marca' => 'HP', 'modelo' => 'ProDesk 400',
            'serie' => null, 'estado' => 'operativo', 'ubicacion_id' => $this->taller->id,
        ], $extra);
    }

    private function usuarioConAcceso(): \App\Models\User
    {
        return $this->crearUsuario(Role::ADMINISTRADOR);
    }

    private function archivoExcel(array $filas): string
    {
        $libro = new Spreadsheet();
        $libro->getActiveSheet()->fromArray($filas);
        $ruta = tempnam(sys_get_temp_dir(), 'inv').'.xlsx';
        (new Xlsx($libro))->save($ruta);

        return $ruta;
    }

    public function test_asigna_el_codigo_dis_0001_a_un_dispositivo_sin_codigo_patrimonial(): void
    {
        $dispositivo = Dispositivo::registrar($this->datos());

        $this->assertSame('DIS-0001', $dispositivo->codigo);
        $this->assertNull($dispositivo->codigo_patrimonial);
        $this->assertDatabaseHas('dispositivos', ['id' => $dispositivo->id, 'codigo' => 'DIS-0001']);
    }

    public function test_los_codigos_son_correlativos_incluso_despues_de_dis_9999(): void
    {
        $codigos = collect(range(1, 3))->map(fn () => Dispositivo::registrar($this->datos())->codigo);
        $this->assertSame(['DIS-0001', 'DIS-0002', 'DIS-0003'], $codigos->all());

        Dispositivo::query()->latest('id')->first()->forceFill(['codigo' => 'DIS-9999'])->saveQuietly();

        $this->assertSame('DIS-10000', Dispositivo::registrar($this->datos())->codigo);
        $this->assertSame('DIS-10001', Dispositivo::registrar($this->datos())->codigo);
    }

    public function test_el_codigo_no_se_puede_imponer_ni_modificar(): void
    {
        $dispositivo = Dispositivo::forceCreate($this->datos(['codigo' => 'DIS-0777']));
        $this->assertSame('DIS-0001', $dispositivo->codigo);

        $dispositivo->forceFill(['codigo' => 'DIS-0500', 'marca' => 'Lenovo'])->save();

        $this->assertDatabaseHas('dispositivos', ['id' => $dispositivo->id, 'codigo' => 'DIS-0001', 'marca' => 'Lenovo']);
    }

    public function test_un_equipo_de_baja_conserva_su_codigo_y_el_codigo_no_se_reutiliza(): void
    {
        $primero = Dispositivo::registrar($this->datos());
        $primero->update(['estado' => 'de_baja']);

        $segundo = Dispositivo::registrar($this->datos());

        $this->assertSame('DIS-0001', $primero->fresh()->codigo);
        $this->assertSame('DIS-0002', $segundo->codigo);
    }

    public function test_en_el_formulario_el_codigo_patrimonial_es_opcional_pero_no_se_repite(): void
    {
        $this->actingAs($this->usuarioConAcceso());

        $this->post(route('dispositivos.store'), $this->datos(['codigo_patrimonial' => '']))->assertSessionHasNoErrors();
        $this->post(route('dispositivos.store'), $this->datos(['codigo_patrimonial' => '']))->assertSessionHasNoErrors();
        $this->post(route('dispositivos.store'), $this->datos(['codigo_patrimonial' => '74089950-0012']))->assertSessionHasNoErrors();

        $this->post(route('dispositivos.store'), $this->datos(['codigo_patrimonial' => '74089950-0012']))
            ->assertSessionHasErrors('codigo_patrimonial');

        $this->assertSame(['DIS-0001', 'DIS-0002', 'DIS-0003'], Dispositivo::orderBy('id')->pluck('codigo')->all());
        $this->assertSame(2, Dispositivo::whereNull('codigo_patrimonial')->count());
    }

    public function test_la_importacion_asigna_un_codigo_a_cada_fila_valida_y_las_filas_con_error_no_lo_consumen(): void
    {
        $ruta = $this->archivoExcel([
            ImportadorDispositivos::COLUMNAS,
            ['', 'Computadora', 'HP', 'ProDesk 400', 'MXL001', '', 'operativo', 'Taller de Computación'],
            ['74089950-0001', 'Impresora', 'Epson', 'L3250', 'X5CK01', '', 'operativo', 'Taller de Computación'],
            ['', 'Proyector', 'Epson', 'PowerLite', 'PX01', '', 'operativo', 'Ambiente inexistente'],
            ['', 'Router', 'TP-Link', 'Archer C6', 'TP01', '', 'operativo', 'Taller de Computación'],
        ]);

        $resultado = app(ImportadorDispositivos::class)->importar($ruta);

        $this->assertSame(3, $resultado['creados']);
        $this->assertSame([2, 3, 5], array_column($resultado['asignados'], 'fila'));
        $this->assertSame(['DIS-0001', 'DIS-0002', 'DIS-0003'], array_column($resultado['asignados'], 'codigo'));
        $this->assertSame(4, $resultado['errores'][0]['fila']);
        $this->assertStringContainsString('Ambiente inexistente', $resultado['errores'][0]['mensaje']);
        $this->assertSame('DIS-0004', Dispositivo::registrar($this->datos())->codigo);
    }

    public function test_la_importacion_rechaza_series_duplicadas_y_trata_s_n_como_sin_serie(): void
    {
        Dispositivo::registrar($this->datos(['serie' => 'MXL001']));

        $ruta = $this->archivoExcel([
            ImportadorDispositivos::COLUMNAS,
            ['', 'Computadora', 'HP', 'ProDesk 400', 'MXL001', '', 'operativo', 'Taller de Computación'],
            ['', 'Monitor', 'LG', '22MK400', 'LG-777', '', 'operativo', 'Taller de Computación'],
            ['', 'Monitor', 'LG', '22MK400', 'LG-777', '', 'operativo', 'Taller de Computación'],
            ['', 'Parlante', 'Genius', 'SP-HF160', 'S/N', '', 'operativo', 'Taller de Computación'],
            ['', 'Parlante', 'Genius', 'SP-HF160', 's/n', '', 'operativo', 'Taller de Computación'],
        ]);

        $resultado = app(ImportadorDispositivos::class)->importar($ruta);

        $this->assertSame(3, $resultado['creados']);
        $this->assertSame([2, 4], array_column($resultado['errores'], 'fila'));
        $this->assertStringContainsString('fila 3', $resultado['errores'][1]['mensaje']);
        $this->assertSame(2, Dispositivo::whereNull('serie')->count());
    }

    public function test_la_busqueda_encuentra_por_codigo_interno_abreviado_o_por_codigo_patrimonial(): void
    {
        Dispositivo::registrar($this->datos(['codigo_patrimonial' => '74089950-0001']));
        Dispositivo::registrar($this->datos());
        Dispositivo::registrar($this->datos());

        $this->assertSame(['DIS-0003'], Dispositivo::buscarCodigo('dis 3')->pluck('codigo')->all());
        $this->assertSame(['DIS-0002'], Dispositivo::buscarCodigo('DIS-0002')->pluck('codigo')->all());
        $this->assertSame(['DIS-0001'], Dispositivo::buscarCodigo('8995')->pluck('codigo')->all());
        $this->assertSame(3, Dispositivo::buscarCodigo('')->count());
    }
}
