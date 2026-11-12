<?php

namespace Tests\Feature\Sprint6;

use App\Models\PreguntaFrecuente;
use App\Services\Sprint6\BaseConocimiento;
use Database\Seeders\PreguntasFrecuentesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * HU21 · «Las respuestas de preguntas frecuentes provienen de la base de
 * conocimiento administrada en el sistema.»
 */
class PreguntasFrecuentesTest extends TestCase
{
    use DatosSigedi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararSprint6();
    }

    public function test_el_administrador_registra_una_pregunta_frecuente(): void
    {
        $this->actingAs($this->usuario('administrador'))
            ->post(route('faq.store'), [
                'pregunta' => '¿Qué hago si el proyector no muestra imagen?',
                'respuesta' => '1) Revise el cable HDMI. 2) Elija la entrada correcta con el botón Source.',
                'palabras_clave' => 'proyector, hdmi, imagen',
                'categoria' => 'Proyectores',
                'activo' => '1',
            ])
            ->assertRedirect(route('faq.index'));

        $this->assertDatabaseHas('preguntas_frecuentes', ['categoria' => 'Proyectores', 'activo' => true]);
    }

    public function test_valida_los_campos_obligatorios_con_mensajes_en_espanol(): void
    {
        $this->actingAs($this->usuario('tecnico'))
            ->from(route('faq.create'))
            ->post(route('faq.store'), ['pregunta' => '', 'respuesta' => ''])
            ->assertRedirect(route('faq.create'))
            ->assertSessionHasErrors(['pregunta', 'respuesta']);

        $this->assertSame(0, PreguntaFrecuente::count());
    }

    public function test_el_usuario_solicitante_no_administra_pero_si_ve_la_ayuda(): void
    {
        (new PreguntasFrecuentesSeeder())->run();
        $usuario = $this->usuario('usuario');

        $this->actingAs($usuario)->get(route('faq.index'))->assertForbidden();
        $this->actingAs($usuario)->post(route('faq.store'), [])->assertForbidden();
        $this->actingAs($usuario)->get(route('ayuda'))->assertOk()->assertSee('¿Qué hago si la impresora no imprime?');
    }

    public function test_el_asistente_responde_con_la_respuesta_registrada(): void
    {
        (new PreguntasFrecuentesSeeder())->run();
        $pregunta = PreguntaFrecuente::where('pregunta', '¿Qué hago si la impresora no imprime?')->firstOrFail();

        $respuesta = app(BaseConocimiento::class)->responder('Profe, la impresora del aula no imprime');

        $this->assertNotNull($respuesta);
        $this->assertStringContainsString(trim(strtok($pregunta->respuesta, "\n")), $respuesta);
        $this->assertSame(1, $pregunta->fresh()->consultas);
    }

    public function test_si_no_hay_coincidencia_no_inventa_una_respuesta(): void
    {
        (new PreguntasFrecuentesSeeder())->run();

        $this->assertNull(app(BaseConocimiento::class)->responder('¿Cuánto cuesta un celular nuevo?'));
        $this->assertNull(app(BaseConocimiento::class)->responder('hola'));
    }

    public function test_los_mensajes_con_codigo_los_atiende_el_flujo_del_sprint_5(): void
    {
        (new PreguntasFrecuentesSeeder())->run();

        $this->assertNull(app(BaseConocimiento::class)->responder('la impresora DIS-0012 no imprime'));
        $this->assertNull(app(BaseConocimiento::class)->responder('INC-2026-001'));
    }

    public function test_lista_las_preguntas_y_responde_por_numero(): void
    {
        (new PreguntasFrecuentesSeeder())->run();
        $primera = PreguntaFrecuente::orderBy('id')->firstOrFail();
        $base = app(BaseConocimiento::class);

        $this->assertStringContainsString($primera->pregunta, (string) $base->responder('faq'));
        $this->assertStringContainsString($primera->pregunta, (string) $base->responder('faq '.$primera->id));
    }

    public function test_una_pregunta_desactivada_no_se_usa(): void
    {
        (new PreguntasFrecuentesSeeder())->run();
        PreguntaFrecuente::where('pregunta', '¿Qué hago si la impresora no imprime?')->update(['activo' => false]);

        $respuesta = app(BaseConocimiento::class)->responder('mi impresora no imprime');

        $this->assertTrue($respuesta === null || ! str_contains($respuesta, '¿Qué hago si la impresora no imprime?'));
    }

    public function test_la_prueba_web_muestra_la_respuesta_del_asistente(): void
    {
        (new PreguntasFrecuentesSeeder())->run();

        $this->actingAs($this->usuario('administrador'))
            ->from(route('faq.index'))
            ->post(route('faq.probar'), ['consulta' => 'no hay internet en el aula'])
            ->assertRedirect(route('faq.index'))
            ->assertSessionHas('sprint6_prueba', fn ($p) => str_contains((string) $p['respuesta'], 'Wi-Fi'));
    }
}
