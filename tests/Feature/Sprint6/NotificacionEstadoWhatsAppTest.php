<?php

namespace Tests\Feature\Sprint6;

use App\Models\Incidencia;
use App\Models\NotificacionWhatsApp;
use App\Services\Sprint6\MensajeroWhatsApp;
use App\Services\Sprint6\NotificadorWhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * HU22 · «Cada cambio de estado de la incidencia envía una notificación al
 * número del solicitante.» Las respuestas de Meta se simulan con Http::fake().
 */
class NotificacionEstadoWhatsAppTest extends TestCase
{
    use DatosSigedi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararSprint6();

        if (! class_exists(Incidencia::class)) {
            $this->markTestSkipped('No existe el modelo App\Models\Incidencia.');
        }

        config([
            'sigedi.notificaciones.habilitadas' => true,
            'sigedi.notificaciones.enviar_en_pruebas' => true,
            'sigedi.whatsapp.token' => 'token-de-prueba',
            'sigedi.whatsapp.phone_number_id' => '123456789',
            'sigedi.whatsapp.version' => 'v23.0',
        ]);
        Cache::forget(MensajeroWhatsApp::CLAVE_BLOQUEO);
    }

    /** Cambia el estado siguiendo el flujo ITIL 4 del Sprint 3 (con técnico y solución cuando corresponde). */
    private function cambiarEstado(int $id, string $fase, ?int $tecnicoId = null): Incidencia
    {
        $incidencia = Incidencia::query()->findOrFail($id);
        if ($tecnicoId && ! $incidencia->tecnico_id) {
            $incidencia->tecnico_id = $tecnicoId;
            $incidencia->fecha_asignacion = now();
        }
        if (in_array($fase, ['resuelta', 'cerrada'], true) && ! $incidencia->solucion) {
            $incidencia->solucion = 'Se reemplazó el cable de energía.';
        }
        if ($fase === 'cerrada') {
            $incidencia->fecha_cierre = now();
        }
        $incidencia->estado = $this->estadoIncidencia($fase);
        $incidencia->save();

        return $incidencia;
    }

    public function test_el_cambio_de_estado_envia_un_aviso_al_numero_del_solicitante(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.PRUEBA1']]], 200)]);
        $solicitante = $this->usuario('usuario', ['whatsapp' => '987 654 321']);
        $tecnico = $this->usuario('tecnico');
        $id = $this->incidencia([
            'solicitante_id' => $solicitante->id,
            'codigo' => 'INC-2026-901',
            'estado' => $this->estadoIncidencia('asignada'),
            'tecnico_id' => $tecnico->id,
            'fecha_asignacion' => now()->subHour(),
        ]);

        $this->actingAs($tecnico);
        $this->cambiarEstado($id, 'en_atencion');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/v23.0/123456789/messages')
            && $r['to'] === '51987654321'
            && str_contains($r['text']['body'], 'INC-2026-901')
            && str_contains($r['text']['body'], 'En atención')
            && str_contains($r['text']['body'], $tecnico->name));

        $this->assertDatabaseHas('whatsapp_notificaciones', [
            'incidencia_id' => $id,
            'user_id' => $solicitante->id,
            'estado_envio' => NotificacionWhatsApp::ENVIADA,
            'wa_message_id' => 'wamid.PRUEBA1',
        ]);
    }

    public function test_si_el_estado_no_cambia_no_se_envia_nada(): void
    {
        Http::fake();
        $id = $this->incidencia();

        $incidencia = Incidencia::query()->findOrFail($id);
        $incidencia->descripcion = 'Descripción corregida sin cambiar el estado';
        $incidencia->save();

        Http::assertNothingSent();
        $this->assertSame(0, NotificacionWhatsApp::count());
    }

    public function test_el_error_131031_no_impide_el_cambio_de_estado_y_queda_registrado(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response([
            'error' => ['message' => '(#131031) Business Account locked', 'code' => 131031, 'error_data' => ['details' => 'Account has been locked']],
        ], 400)]);
        $id = $this->incidencia();
        $tecnico = $this->usuario('tecnico');

        $this->actingAs($this->usuario('administrador'));
        $this->cambiarEstado($id, 'asignada', $tecnico->id);

        $this->assertSame($this->estadoIncidencia('asignada'), (string) Incidencia::query()->findOrFail($id)->getRawOriginal('estado'));
        $aviso = NotificacionWhatsApp::query()->where('incidencia_id', $id)->firstOrFail();
        $this->assertSame(NotificacionWhatsApp::FALLIDA, $aviso->estado_envio);
        $this->assertSame('131031', $aviso->codigo_error);
        $this->assertNotNull(app(MensajeroWhatsApp::class)->bloqueoActivo());
    }

    public function test_fuera_de_la_ventana_de_24_horas_queda_pendiente_y_se_entrega_cuando_el_usuario_escribe(): void
    {
        $solicitante = $this->usuario('usuario', ['whatsapp' => '+51 912 345 678']);
        $tecnico = $this->usuario('tecnico');
        $id = $this->incidencia([
            'solicitante_id' => $solicitante->id,
            'estado' => $this->estadoIncidencia('en_atencion'),
            'tecnico_id' => $tecnico->id,
            'fecha_asignacion' => now()->subHours(3),
        ]);

        Http::fakeSequence('graph.facebook.com/*')
            ->push(['error' => ['message' => 'Re-engagement message', 'code' => 131047]], 400)
            ->push(['messages' => [['id' => 'wamid.PENDIENTE']]], 200);

        $this->actingAs($tecnico);
        $this->cambiarEstado($id, 'resuelta');

        $aviso = NotificacionWhatsApp::query()->where('incidencia_id', $id)->firstOrFail();
        $this->assertSame(NotificacionWhatsApp::PENDIENTE, $aviso->estado_envio);

        $entregados = app(NotificadorWhatsApp::class)->alEscribirUsuario('51912345678');

        $this->assertSame(1, $entregados);
        $this->assertSame(NotificacionWhatsApp::ENVIADA, $aviso->fresh()->estado_envio);
    }

    public function test_un_solicitante_sin_numero_de_whatsapp_se_omite(): void
    {
        Http::fake();
        $solicitante = $this->usuario('usuario', ['whatsapp' => '']);
        $id = $this->incidencia(['solicitante_id' => $solicitante->id]);
        $tecnico = $this->usuario('tecnico');

        $this->actingAs($this->usuario('administrador'));
        $this->cambiarEstado($id, 'asignada', $tecnico->id);

        Http::assertNothingSent();
        $this->assertSame(NotificacionWhatsApp::OMITIDA, NotificacionWhatsApp::query()->firstOrFail()->estado_envio);
    }

    public function test_extrae_los_remitentes_del_payload_del_webhook(): void
    {
        $payload = json_encode(['entry' => [['changes' => [['value' => ['messages' => [['from' => '51910118188', 'type' => 'text']]]]]]]]);

        $this->assertSame(['51910118188'], \App\Services\Sprint6\EntregaPendientesWhatsApp::remitentes((string) $payload));
        $this->assertSame([], \App\Services\Sprint6\EntregaPendientesWhatsApp::remitentes('{"entry":[{"changes":[{"value":{"statuses":[{"status":"read"}]}}]}]}'));
    }
}
