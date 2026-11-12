<?php

namespace Tests\Feature\Sprint6;

use App\Services\Sprint6\MensajeroWhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Integración final web–WhatsApp: estado del canal, diagnóstico de Meta y simulador.
 */
class CanalWhatsAppTest extends TestCase
{
    use DatosSigedi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararSprint6();
        config([
            'sigedi.whatsapp.token' => 'token-de-prueba',
            'sigedi.whatsapp.phone_number_id' => '123456789',
            'sigedi.whatsapp.waba_id' => null,
        ]);
        Cache::forget(MensajeroWhatsApp::CLAVE_BLOQUEO);
        Cache::forget(MensajeroWhatsApp::CLAVE_SALUD);
    }

    public function test_solo_el_administrador_ve_el_canal(): void
    {
        $this->actingAs($this->usuario('administrador'))->get(route('whatsapp.canal'))
            ->assertOk()
            ->assertSee('Canal WhatsApp')
            ->assertSee('Avisos de cambio de estado (HU22)');

        $this->actingAs($this->usuario('tecnico'))->get(route('whatsapp.canal'))->assertForbidden();
    }

    public function test_el_diagnostico_muestra_el_bloqueo_informado_por_meta(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response([
            'health_status' => [
                'can_send_message' => 'BLOCKED',
                'entities' => [[
                    'entity_type' => 'PHONE_NUMBER',
                    'id' => '123456789',
                    'can_send_message' => 'BLOCKED',
                    'errors' => [['error_code' => 131031, 'error_description' => 'Business account locked', 'possible_solution' => 'Request a review']],
                ]],
            ],
            'id' => '123456789',
        ], 200)]);

        $admin = $this->usuario('administrador');
        $this->actingAs($admin)
            ->from(route('whatsapp.canal'))
            ->post(route('whatsapp.diagnostico'))
            ->assertRedirect(route('whatsapp.canal'))
            ->assertSessionHas('sprint6_error');

        $this->actingAs($admin)->get(route('whatsapp.canal'))
            ->assertSee('BLOCKED')
            ->assertSee('Business account locked');
    }

    public function test_el_diagnostico_disponible_libera_la_pausa_de_envios(): void
    {
        app(MensajeroWhatsApp::class)->marcarBloqueo('131031', 'Account has been locked');
        Http::fake(['graph.facebook.com/*' => Http::response(['health_status' => ['can_send_message' => 'AVAILABLE', 'entities' => []], 'id' => '1'], 200)]);

        $this->actingAs($this->usuario('administrador'))
            ->from(route('whatsapp.canal'))
            ->post(route('whatsapp.diagnostico'))
            ->assertSessionHas('sprint6_ok');

        $this->assertNull(app(MensajeroWhatsApp::class)->bloqueoActivo());
    }

    public function test_normaliza_los_numeros_de_peru(): void
    {
        $this->assertSame('51910118188', MensajeroWhatsApp::normalizarNumero('910118188'));
        $this->assertSame('51910118188', MensajeroWhatsApp::normalizarNumero('+51 910 118 188'));
        $this->assertSame('910118188', MensajeroWhatsApp::ultimosNueve('+51 910-118-188'));
        $this->assertNull(MensajeroWhatsApp::normalizarNumero(''));
    }
}
