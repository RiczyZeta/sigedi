<?php

namespace Tests\Feature\Sprint6;

use App\Services\Sprint6\Indicadores;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * HU23 · «El panel muestra dispositivos por estado, incidencias por estado y
 * categoría, y tiempo promedio de atención, calculados desde la base de datos.»
 */
class PanelIndicadoresTest extends TestCase
{
    use DatosSigedi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararSprint6();
    }

    public function test_el_tiempo_promedio_de_atencion_se_calcula_desde_la_base_de_datos(): void
    {
        $this->incidenciaCerrada(2);
        $this->incidenciaCerrada(4);
        $this->incidencia(); // abierta: no entra al promedio

        $datos = app(Indicadores::class)->calcular();

        $this->assertSame(2, $datos['tiempos']['atencion']['cantidad']);
        $this->assertEqualsWithDelta(3.0, $datos['tiempos']['atencion']['promedio'], 0.01);
        $this->assertSame(1, $datos['resumen']['abiertas']);
    }

    public function test_cuenta_dispositivos_por_estado(): void
    {
        $this->dispositivo(['estado' => $this->estadoDispositivo('operativo')]);
        $this->dispositivo(['estado' => $this->estadoDispositivo('operativo')]);
        $this->dispositivo(['estado' => $this->estadoDispositivo('inoperativo')]);
        $this->dispositivo(['estado' => $this->estadoDispositivo('baja')]);

        $estados = collect(app(Indicadores::class)->calcular()['dispositivos_estado'])->pluck('total', 'clave');

        $this->assertSame(2, $estados['operativo']);
        $this->assertSame(1, $estados['inoperativo']);
        $this->assertSame(1, $estados['baja']);
        $this->assertSame(0, $estados['mantenimiento']);
    }

    public function test_cuenta_incidencias_por_estado_y_por_categoria(): void
    {
        $this->incidencia(['categoria' => 'Hardware']);
        $this->incidencia(['categoria' => 'Hardware', 'estado' => $this->estadoIncidencia('asignada')]);
        $this->incidencia(['categoria' => 'Software', 'estado' => $this->estadoIncidencia('en_atencion')]);

        $datos = app(Indicadores::class)->calcular();
        $porEstado = collect($datos['incidencias_estado'])->pluck('total', 'clave');
        $porCategoria = collect($datos['incidencias_categoria'])->pluck('total', 'etiqueta');

        $this->assertSame(1, $porEstado['registrada']);
        $this->assertSame(1, $porEstado['asignada']);
        $this->assertSame(1, $porEstado['en_atencion']);
        $this->assertSame(2, $porCategoria['Hardware']);
        $this->assertSame(1, $porCategoria['Software']);
    }

    public function test_el_filtro_de_periodo_excluye_incidencias_fuera_del_rango(): void
    {
        $this->incidenciaCerrada(1, ['created_at' => now()->subMonths(3)]);
        $this->incidenciaCerrada(5, ['created_at' => now()->subDays(3)]);

        $datos = app(Indicadores::class)->calcular(now()->subDays(10), now());

        $this->assertSame(1, $datos['resumen']['registradas_periodo']);
        $this->assertEqualsWithDelta(5.0, $datos['tiempos']['atencion']['promedio'], 0.01);
    }

    public function test_el_administrador_ve_el_panel_con_los_indicadores(): void
    {
        $this->incidenciaCerrada(3);
        $admin = $this->usuario('administrador');

        $this->actingAs($admin)
            ->get(route('indicadores.index'))
            ->assertOk()
            ->assertSee('Panel de indicadores')
            ->assertSee('Tiempo promedio de atención')
            ->assertSee('3,0 h')
            ->assertSee('Dispositivos por estado')
            ->assertSee('Incidencias por categoría');
    }

    public function test_el_tecnico_accede_y_el_usuario_solicitante_recibe_403(): void
    {
        $this->actingAs($this->usuario('tecnico'))->get(route('indicadores.index'))->assertOk();
        $this->actingAs($this->usuario('usuario'))->get(route('indicadores.index'))->assertForbidden();
    }

    public function test_sin_sesion_redirige_al_inicio_de_sesion(): void
    {
        $this->get(route('indicadores.index'))->assertRedirect();
    }
}
