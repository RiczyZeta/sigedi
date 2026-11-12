<?php

namespace Tests\Feature;

use App\Models\Bitacora;
use App\Models\Dispositivo;
use App\Models\Incidencia;
use App\Models\Role;
use App\Models\Ubicacion;
use App\Models\User;
use App\Models\WhatsappConversacion;
use App\Services\WhatsApp\AsistenteWhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/** HU20 - Reporte de incidencias por WhatsApp con confirmación y número de ticket. */
class ReporteWhatsAppTest extends TestCase
{
    use RefreshDatabase, CreaUsuarios;

    private AsistenteWhatsApp $asistente;

    private User $docente;

    private Dispositivo $impresora;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.gemini' => ['key' => null, 'model' => 'gemini-prueba']]);
        Http::preventStrayRequests();

        $this->asistente = app(AsistenteWhatsApp::class);
        $this->docente = $this->crearUsuario(Role::USUARIO, ['name' => 'Rosa Pérez', 'whatsapp' => '987654321']);
        $this->impresora = Dispositivo::registrar([
            'tipo' => 'Impresora', 'marca' => 'Epson', 'modelo' => 'L3250', 'estado' => 'operativo',
            'ubicacion_id' => Ubicacion::create(['nombre' => 'Laboratorio 1'])->id,
        ]);
    }

    private function escribir(string $texto): string
    {
        return $this->asistente->responder('51987654321', $texto);
    }

    private function codigoEsperado(): string
    {
        return 'INC-'.now()->year.'-001';
    }

    public function test_el_reporte_con_equipo_y_descripcion_pide_confirmacion_antes_de_registrar(): void
    {
        $respuesta = $this->escribir('la impresora DIS-0001 no imprime nada desde ayer');

        $this->assertStringContainsString('Voy a registrar este reporte', $respuesta);
        $this->assertStringContainsString('DIS-0001', $respuesta);
        $this->assertStringContainsString('Laboratorio 1', $respuesta);
        $this->assertStringContainsString('Impresión', $respuesta);
        $this->assertStringContainsString('la impresora no imprime nada desde ayer', $respuesta);
        $this->assertStringContainsString('Responde *SÍ*', $respuesta);

        $this->assertSame(0, Incidencia::count());
        $this->assertSame(WhatsappConversacion::CONFIRMAR_REPORTE, WhatsappConversacion::firstOrFail()->estado);
    }

    public function test_al_confirmar_con_si_se_crea_la_incidencia_por_whatsapp_y_se_entrega_el_ticket(): void
    {
        $this->escribir('la impresora DIS-0001 no imprime nada desde ayer');
        $respuesta = $this->escribir('Sí');

        $this->assertStringContainsString($this->codigoEsperado(), $respuesta);

        $incidencia = Incidencia::firstOrFail();
        $this->assertSame($this->codigoEsperado(), $incidencia->codigo);
        $this->assertSame('whatsapp', $incidencia->canal);
        $this->assertSame($this->docente->id, $incidencia->solicitante_id);
        $this->assertSame($this->impresora->id, $incidencia->dispositivo_id);
        $this->assertSame('Impresión', $incidencia->categoria);
        $this->assertSame('medio', $incidencia->impacto);
        $this->assertSame('media', $incidencia->urgencia);
        $this->assertSame('media', $incidencia->prioridad);   // misma matriz ITIL 4 que la versión web
        $this->assertSame('registrada', $incidencia->estado);
        $this->assertSame(WhatsappConversacion::INICIO, WhatsappConversacion::firstOrFail()->estado);
    }

    public function test_al_responder_no_se_cancela_el_reporte_sin_crear_la_incidencia(): void
    {
        $this->escribir('la impresora DIS-0001 no imprime nada desde ayer');
        $respuesta = $this->escribir('no');

        $this->assertStringContainsString('Reporte cancelado', $respuesta);
        $this->assertSame(0, Incidencia::count());
        $this->assertSame(WhatsappConversacion::INICIO, WhatsappConversacion::firstOrFail()->estado);
    }

    public function test_si_falta_el_codigo_del_equipo_lo_pide_y_continua_el_reporte(): void
    {
        $this->assertStringContainsString('¿Cuál es el código del equipo?', $this->escribir('mi impresora no imprime desde ayer'));
        $this->assertSame(WhatsappConversacion::ESPERAR_DISPOSITIVO, WhatsappConversacion::firstOrFail()->estado);

        $respuesta = $this->escribir('DIS-0001');

        $this->assertStringContainsString('Voy a registrar este reporte', $respuesta);   // conserva la descripción del primer mensaje
        $this->assertStringContainsString('mi impresora no imprime desde ayer', $respuesta);
        $this->assertSame(0, Incidencia::count());
    }

    public function test_si_la_descripcion_es_muy_corta_pide_que_explique_la_falla(): void
    {
        $this->assertStringContainsString('mínimo 10 caracteres', $this->escribir('DIS-0001 falla'));
        $this->assertSame(WhatsappConversacion::ESPERAR_DESCRIPCION, WhatsappConversacion::firstOrFail()->estado);

        $this->assertStringContainsString('un poco más de detalle', $this->escribir('mal'));

        $respuesta = $this->escribir('el papel se atasca y sale en blanco');

        $this->assertStringContainsString('Voy a registrar este reporte', $respuesta);
        $this->assertStringContainsString('el papel se atasca y sale en blanco', $respuesta);
        $this->assertSame(0, Incidencia::count());
    }

    public function test_un_equipo_dado_de_baja_no_admite_reportes(): void
    {
        $baja = Dispositivo::registrar(['tipo' => 'Monitor', 'estado' => 'de_baja']);

        $respuesta = $this->escribir($baja->codigo.' no enciende desde ayer');

        $this->assertStringContainsString('dado de baja y no admite reportes', $respuesta);
        $this->assertSame(0, Incidencia::count());
        $this->assertSame(0, WhatsappConversacion::where('estado', '!=', WhatsappConversacion::INICIO)->count());
    }

    public function test_un_codigo_inexistente_no_crea_la_incidencia(): void
    {
        $respuesta = $this->escribir('la impresora DIS-0099 no imprime nada');

        $this->assertStringContainsString('No encontré ningún equipo con el código «DIS-0099»', $respuesta);
        $this->assertSame(WhatsappConversacion::ESPERAR_DISPOSITIVO, WhatsappConversacion::firstOrFail()->estado);

        $this->escribir('cancelar');
        $this->assertSame(0, Incidencia::count());
    }

    public function test_la_creacion_queda_en_la_bitacora_con_el_usuario_que_escribio(): void
    {
        $this->escribir('la impresora DIS-0001 no imprime nada desde ayer');
        $this->escribir('sí');

        $registro = Bitacora::where('accion', 'registro_incidencia')->firstOrFail();

        $this->assertSame($this->docente->id, $registro->user_id);
        $this->assertStringContainsString($this->codigoEsperado(), $registro->descripcion);
        $this->assertStringContainsString('whatsapp', $registro->descripcion);
        $this->assertSame($this->impresora->id, $registro->dispositivo_id);
        $this->assertFalse(auth()->check(), 'El asistente no debe dejar una sesión abierta.');
    }

    public function test_la_incidencia_aparece_en_el_listado_del_sistema_web(): void
    {
        $this->escribir('la impresora DIS-0001 no imprime nada desde ayer');
        $this->escribir('sí');

        $this->actingAs($this->docente)
            ->get(route('incidencias.index'))
            ->assertOk()
            ->assertSee($this->codigoEsperado());
    }

    public function test_una_conversacion_vencida_se_reinicia_y_no_se_asocia_a_un_reporte_antiguo(): void
    {
        $this->escribir('la impresora DIS-0001 no imprime nada desde ayer');

        $this->travel(31)->minutes();

        $respuesta = $this->escribir('sí');

        $this->assertStringContainsString('No tengo ningún reporte en curso', $respuesta);
        $this->assertSame(0, Incidencia::count());
    }
}
