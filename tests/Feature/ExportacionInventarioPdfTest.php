<?php

namespace Tests\Feature;

use App\Models\Dispositivo;
use App\Models\Role;
use App\Models\Ubicacion;
use App\Services\InventarioPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/** HU08 - Exportación del inventario de dispositivos en PDF (Sprint 6). */
class ExportacionInventarioPdfTest extends TestCase
{
    use RefreshDatabase, CreaUsuarios;

    private function dispositivo(string $patrimonial, array $atributos = []): Dispositivo
    {
        return Dispositivo::create(array_merge([
            'codigo_patrimonial' => $patrimonial,
            'tipo' => 'Computadora',
            'estado' => 'operativo',
        ], $atributos));
    }

    // ------------------------------------------------------------ Acceso (RNF de seguridad)

    public function test_el_administrador_descarga_el_inventario_en_pdf(): void
    {
        $admin = $this->crearUsuario(Role::ADMINISTRADOR);
        $this->dispositivo('PC-001', ['marca' => 'HP', 'modelo' => 'ProDesk 400']);
        $this->dispositivo('PC-002', ['estado' => 'inoperativo']);

        $respuesta = $this->actingAs($admin)->get(route('dispositivos.exportar.pdf'));

        $respuesta->assertOk();
        $this->assertStringContainsString('application/pdf', $respuesta->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $respuesta->headers->get('Content-Disposition'));
        $this->assertStringContainsString('inventario-dispositivos-', $respuesta->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());
    }

    public function test_tecnico_y_usuario_solicitante_no_pueden_exportar(): void
    {
        $this->dispositivo('PC-001');

        $this->actingAs($this->crearUsuario(Role::TECNICO))
            ->get(route('dispositivos.exportar.pdf'))->assertForbidden();

        $this->actingAs($this->crearUsuario(Role::USUARIO))
            ->get(route('dispositivos.exportar.pdf'))->assertForbidden();
    }

    public function test_un_visitante_es_enviado_al_login(): void
    {
        $this->get(route('dispositivos.exportar.pdf'))->assertRedirect(route('login'));
    }

    public function test_un_usuario_desactivado_no_puede_exportar(): void
    {
        $admin = $this->crearUsuario(Role::ADMINISTRADOR, ['activo' => false]);

        $this->actingAs($admin)->get(route('dispositivos.exportar.pdf'))->assertRedirect();
    }

    // ------------------------------------------------------------ Contenido

    public function test_el_pdf_se_genera_aunque_no_haya_dispositivos(): void
    {
        $admin = $this->crearUsuario(Role::ADMINISTRADOR);

        $respuesta = $this->actingAs($admin)->get(route('dispositivos.exportar.pdf'));

        $respuesta->assertOk();
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());
    }

    public function test_la_exportacion_respeta_los_filtros_del_listado(): void
    {
        $admin = $this->crearUsuario(Role::ADMINISTRADOR);
        $taller = Ubicacion::firstOrCreate(['nombre' => 'Taller de Computación']);
        $direccion = Ubicacion::firstOrCreate(['nombre' => 'Dirección']);

        $this->dispositivo('LAB-PC-001', ['ubicacion_id' => $taller->id]);
        $this->dispositivo('LAB-PC-002', ['ubicacion_id' => $taller->id, 'estado' => 'inoperativo']);
        $this->dispositivo('DIR-PC-001', ['ubicacion_id' => $direccion->id]);
        $this->dispositivo('IMP-010', ['tipo' => 'Impresora', 'ubicacion_id' => $taller->id]);

        $servicio = app(InventarioPdf::class);

        $todos = $servicio->datos([], $admin);
        $this->assertSame(4, $todos['total']);
        $this->assertSame([], $todos['criterios']);

        $porUbicacion = $servicio->datos(['ubicacion_id' => $taller->id], $admin);
        $this->assertSame(3, $porUbicacion['total']);
        $this->assertSame('Taller de Computación', $porUbicacion['criterios']['Ubicación']);

        $combinado = $servicio->datos(['ubicacion_id' => $taller->id, 'tipo' => 'Computadora', 'estado' => 'inoperativo'], $admin);
        $this->assertSame(1, $combinado['total']);
        $this->assertSame('LAB-PC-002', $combinado['dispositivos']->first()->codigo_patrimonial);

        $porTexto = $servicio->datos(['q' => 'imp-0'], $admin);
        $this->assertSame(1, $porTexto['total']);
    }

    public function test_el_resumen_cuenta_los_dispositivos_por_estado(): void
    {
        $admin = $this->crearUsuario(Role::ADMINISTRADOR);
        $this->dispositivo('A-1');
        $this->dispositivo('A-2');
        $this->dispositivo('A-3', ['estado' => 'en_mantenimiento']);
        $this->dispositivo('A-4', ['estado' => 'de_baja']);

        $datos = app(InventarioPdf::class)->datos([], $admin);

        $this->assertSame(
            ['operativo' => 2, 'en_mantenimiento' => 1, 'inoperativo' => 0, 'de_baja' => 1],
            $datos['porEstado']
        );
    }

    public function test_el_documento_muestra_los_equipos_los_filtros_y_quien_lo_emite(): void
    {
        $admin = $this->crearUsuario(Role::ADMINISTRADOR, ['name' => 'Ana Administradora']);
        $taller = Ubicacion::firstOrCreate(['nombre' => 'Taller de Computación']);
        $this->dispositivo('PC-001', ['marca' => 'HP', 'modelo' => 'ProDesk 400', 'ubicacion_id' => $taller->id]);

        $html = view('dispositivos.pdf-inventario',
            app(InventarioPdf::class)->datos(['ubicacion_id' => $taller->id], $admin)
        )->render();

        $this->assertStringContainsString('Inventario de dispositivos tecnológicos', $html);
        $this->assertStringContainsString('PC-001', $html);
        $this->assertStringContainsString('HP ProDesk 400', $html);
        $this->assertStringContainsString('Filtros aplicados', $html);
        $this->assertStringContainsString('Taller de Computación', $html);
        $this->assertStringContainsString('Ana Administradora', $html);
        $this->assertStringContainsString('V.° B.° Jefe de Talleres', $html);
    }

    public function test_el_documento_vacio_informa_que_no_hay_dispositivos(): void
    {
        $admin = $this->crearUsuario(Role::ADMINISTRADOR);

        $html = view('dispositivos.pdf-inventario', app(InventarioPdf::class)->datos(['q' => 'no-existe'], $admin))->render();

        $this->assertStringContainsString('No hay dispositivos registrados con los criterios indicados.', $html);
    }

    public function test_los_datos_se_escapan_en_el_documento(): void
    {
        $admin = $this->crearUsuario(Role::ADMINISTRADOR);
        $this->dispositivo('XSS-1', ['marca' => '<script>alert(1)</script>']);

        $html = view('dispositivos.pdf-inventario', app(InventarioPdf::class)->datos([], $admin))->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_filtros_con_formato_invalido_no_rompen_la_exportacion(): void
    {
        $admin = $this->crearUsuario(Role::ADMINISTRADOR);
        $this->dispositivo('PC-001');

        // q[]=x llega como arreglo; estado desconocido; ubicación inexistente
        $this->actingAs($admin)
            ->get(route('dispositivos.exportar.pdf', ['q' => ['x'], 'estado' => 'roto', 'ubicacion_id' => 9999]))
            ->assertOk();
    }

    // ------------------------------------------------------------ Interfaz

    public function test_el_boton_exportar_aparece_solo_para_el_administrador(): void
    {
        $this->dispositivo('PC-001');

        $this->actingAs($this->crearUsuario(Role::ADMINISTRADOR))
            ->get(route('dispositivos.index'))
            ->assertOk()
            ->assertSee('Exportar PDF');

        $this->actingAs($this->crearUsuario(Role::TECNICO))
            ->get(route('dispositivos.index'))
            ->assertOk()
            ->assertDontSee('Exportar PDF');
    }

    public function test_el_boton_conserva_los_filtros_de_la_busqueda(): void
    {
        $this->dispositivo('PC-001');

        $this->actingAs($this->crearUsuario(Role::ADMINISTRADOR))
            ->get(route('dispositivos.index', ['estado' => 'operativo', 'q' => 'PC']))
            ->assertOk()
            ->assertSee('exportar-dispositivos/pdf?', false)
            ->assertSee('estado=operativo', false);
    }
}
