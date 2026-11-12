<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\WhatsappMensaje;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as SolicitudHttp;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/**
 * HU17 - Conexión con WhatsApp Business Cloud API.
 * Las llamadas a Meta se simulan con Http::fake(): las pruebas no dependen de internet.
 */
class WhatsAppWebhookTest extends TestCase
{
    use RefreshDatabase, CreaUsuarios;

    private const SECRETO = 'clave-secreta-de-prueba';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.whatsapp' => [
            'token' => 'token-de-prueba',
            'phone_number_id' => '111222333',
            'business_account_id' => '444555666',
            'verify_token' => 'sigedi-verificacion',
            'app_secret' => self::SECRETO,
            'api_version' => 'v23.0',
        ]]);

        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.respuesta']]])]);
    }

    private function mensajeDeTexto(string $de, string $texto, string $id = 'wamid.ABC123'): array
    {
        return ['object' => 'whatsapp_business_account', 'entry' => [[
            'id' => '444555666',
            'changes' => [['field' => 'messages', 'value' => [
                'messaging_product' => 'whatsapp',
                'metadata' => ['display_phone_number' => '15550000000', 'phone_number_id' => '111222333'],
                'contacts' => [['profile' => ['name' => 'Docente'], 'wa_id' => $de]],
                'messages' => [['from' => $de, 'id' => $id, 'timestamp' => '1761300000', 'type' => 'text', 'text' => ['body' => $texto]]],
            ]]],
        ]]];
    }

    private function enviarAlWebhook(array $carga, ?string $firma = null)
    {
        $json = json_encode($carga);
        $firma ??= 'sha256='.hash_hmac('sha256', $json, self::SECRETO);

        return $this->call('POST', '/webhook/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $firma,
        ], $json);
    }

    public function test_meta_verifica_el_webhook_y_recibe_el_challenge(): void
    {
        $this->get('/webhook/whatsapp?hub.mode=subscribe&hub.verify_token=sigedi-verificacion&hub.challenge=1158201444')
            ->assertOk()
            ->assertSeeText('1158201444');
    }

    public function test_la_verificacion_con_token_incorrecto_se_rechaza(): void
    {
        $this->get('/webhook/whatsapp?hub.mode=subscribe&hub.verify_token=otro&hub.challenge=123')
            ->assertForbidden();
    }

    public function test_una_notificacion_sin_firma_se_rechaza(): void
    {
        $this->postJson('/webhook/whatsapp', $this->mensajeDeTexto('51987654321', 'Hola'))->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_una_notificacion_con_firma_alterada_se_rechaza(): void
    {
        $this->enviarAlWebhook($this->mensajeDeTexto('51987654321', 'Hola'), 'sha256='.str_repeat('0', 64))
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_un_mensaje_valido_se_responde_en_el_mismo_chat(): void
    {
        $this->crearUsuario(Role::USUARIO, ['name' => 'Rosa Pérez', 'whatsapp' => '987654321', 'activo' => true]);

        $this->enviarAlWebhook($this->mensajeDeTexto('51987654321', 'Hola'))->assertOk();

        Http::assertSent(fn (SolicitudHttp $s) => $s->url() === 'https://graph.facebook.com/v23.0/111222333/messages'
            && $s->hasHeader('Authorization', 'Bearer token-de-prueba')
            && $s['to'] === '51987654321'
            && $s['type'] === 'text'
            && str_contains($s['text']['body'], 'Hola, Rosa'));
    }

    public function test_las_notificaciones_de_estado_no_generan_respuesta(): void
    {
        $carga = ['object' => 'whatsapp_business_account', 'entry' => [[
            'changes' => [['field' => 'messages', 'value' => [
                'statuses' => [['id' => 'wamid.X', 'status' => 'delivered', 'recipient_id' => '51987654321']],
            ]]],
        ]]];

        $this->enviarAlWebhook($carga)->assertOk();

        Http::assertNothingSent();
    }

    public function test_un_mensaje_reenviado_por_meta_se_responde_una_sola_vez(): void
    {
        $this->crearUsuario(Role::USUARIO, ['whatsapp' => '987654321', 'activo' => true]);
        $carga = $this->mensajeDeTexto('51987654321', 'Hola', 'wamid.REPETIDO');

        $this->enviarAlWebhook($carga)->assertOk();
        $this->enviarAlWebhook($carga)->assertOk();

        Http::assertSentCount(1);
    }

    public function test_el_identificador_del_mensaje_se_guarda_y_evita_atenderlo_dos_veces_aunque_se_limpie_la_cache(): void
    {
        $this->crearUsuario(Role::USUARIO, ['whatsapp' => '987654321', 'activo' => true]);
        $carga = $this->mensajeDeTexto('51987654321', 'Hola', 'wamid.PERSISTENTE');

        $this->enviarAlWebhook($carga)->assertOk();
        \Illuminate\Support\Facades\Cache::flush();
        $this->enviarAlWebhook($carga)->assertOk();

        Http::assertSentCount(1);
        $this->assertSame(1, WhatsappMensaje::where('wa_message_id', 'wamid.PERSISTENTE')->count());
    }

    public function test_cada_mensaje_atendido_queda_registrado_con_el_numero_enmascarado(): void
    {
        $this->crearUsuario(Role::USUARIO, ['name' => 'Rosa Pérez', 'whatsapp' => '987654321', 'activo' => true]);

        $this->enviarAlWebhook($this->mensajeDeTexto('51987654321', 'Hola'))->assertOk();

        $registro = WhatsappMensaje::firstOrFail();
        $this->assertSame('***321', $registro->telefono);
        $this->assertSame('saludo', $registro->intencion);
        $this->assertSame('enviado', $registro->estado_envio);
        $this->assertStringNotContainsString('987654321', (string) $registro->texto.$registro->respuesta.$registro->telefono);
    }

    public function test_si_meta_rechaza_el_envio_se_registra_el_error_de_envio(): void
    {
        // Se reemplaza la simulación del setUp: en Http::fake() la primera coincidencia es la que responde.
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'Token vencido']], 401)]);
        $this->crearUsuario(Role::USUARIO, ['whatsapp' => '987654321', 'activo' => true]);

        $this->enviarAlWebhook($this->mensajeDeTexto('51987654321', 'Hola'))->assertOk();

        $this->assertSame('error', WhatsappMensaje::firstOrFail()->estado_envio);
    }
}
