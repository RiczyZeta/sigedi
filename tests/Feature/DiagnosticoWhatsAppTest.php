<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as SolicitudHttp;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Sprint 5 (semana 10) - Puesta en marcha con WhatsApp real: comando whatsapp:diagnostico.
 * Meta y el túnel se simulan con Http::fake(): las pruebas no dependen de internet.
 */
class DiagnosticoWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    private const TUNEL = 'https://demo-sigedi.trycloudflare.com/webhook/whatsapp';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.whatsapp' => [
            'token' => 'token-de-prueba',
            'phone_number_id' => '111222333',
            'business_account_id' => '444555666',
            'verify_token' => 'sigedi-verificacion',
            'app_secret' => 'clave-secreta-de-prueba',
            'api_version' => 'v23.0',
        ]]);
        config(['services.gemini' => ['key' => null, 'model' => 'gemini-prueba']]);
    }

    /** Respuestas de Meta cuando todo está bien configurado. */
    private function metaCorrecto(array $extra = []): void
    {
        Http::fake($extra + [
            'graph.facebook.com/v23.0/444555666/subscribed_apps' => Http::response(['data' => [['whatsapp_business_api_data' => ['name' => 'SIGEDI']]]]),
            'graph.facebook.com/v23.0/111222333*' => Http::response(['display_phone_number' => '+1 555 000 0000', 'verified_name' => 'Test Number', 'id' => '111222333']),
        ]);
    }

    /** Simula SIGEDI detrás del túnel: responde el reto si el token coincide y rechaza lo que no viene firmado. */
    private function tunel(int $estadoSinFirma = 403): \Closure
    {
        return function (SolicitudHttp $solicitud) use ($estadoSinFirma) {
            if ($solicitud->method() === 'POST') {
                return Http::response('Firma no válida.', $estadoSinFirma);
            }

            parse_str((string) parse_url($solicitud->url(), PHP_URL_QUERY), $parametros);

            return ($parametros['hub_verify_token'] ?? null) === 'sigedi-verificacion'
                ? Http::response((string) ($parametros['hub_challenge'] ?? ''), 200)
                : Http::response('Token de verificación no válido.', 403);
        };
    }

    public function test_sin_credenciales_el_diagnostico_falla_sin_llamar_a_meta(): void
    {
        config(['services.whatsapp.token' => null]);
        Http::fake();

        $this->artisan('whatsapp:diagnostico')->assertFailed();

        Http::assertNothingSent();
    }

    public function test_con_credenciales_validas_consulta_el_numero_en_la_graph_api(): void
    {
        $this->metaCorrecto();

        $this->artisan('whatsapp:diagnostico')->assertSuccessful();

        Http::assertSent(fn (SolicitudHttp $s) => str_starts_with($s->url(), 'https://graph.facebook.com/v23.0/111222333')
            && $s->hasHeader('Authorization', 'Bearer token-de-prueba'));
    }

    public function test_un_token_vencido_hace_fallar_el_diagnostico(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'Error validating access token', 'code' => 190]], 401)]);

        $this->artisan('whatsapp:diagnostico')->assertFailed();
    }

    public function test_la_opcion_url_verifica_el_webhook_a_traves_del_tunel(): void
    {
        $this->metaCorrecto(['demo-sigedi.trycloudflare.com/*' => $this->tunel()]);

        $this->artisan('whatsapp:diagnostico', ['--url' => self::TUNEL])->assertSuccessful();

        Http::assertSent(fn (SolicitudHttp $s) => $s->method() === 'GET'
            && str_starts_with($s->url(), self::TUNEL)
            && str_contains($s->url(), 'hub.verify_token=sigedi-verificacion'));
    }

    public function test_si_el_token_de_verificacion_no_coincide_el_diagnostico_falla(): void
    {
        config(['services.whatsapp.verify_token' => 'otro-token']);
        $this->metaCorrecto(['demo-sigedi.trycloudflare.com/*' => $this->tunel()]);

        $this->artisan('whatsapp:diagnostico', ['--url' => self::TUNEL])->assertFailed();
    }

    public function test_si_el_webhook_acepta_notificaciones_sin_firma_el_diagnostico_lo_advierte(): void
    {
        $this->metaCorrecto(['demo-sigedi.trycloudflare.com/*' => $this->tunel(200)]);

        $this->artisan('whatsapp:diagnostico', ['--url' => self::TUNEL])->assertFailed();
    }

    public function test_la_opcion_suscribir_suscribe_la_app_a_la_cuenta_de_whatsapp(): void
    {
        Http::fake([
            'graph.facebook.com/v23.0/444555666/subscribed_apps' => fn (SolicitudHttp $s) => $s->method() === 'POST'
                ? Http::response(['success' => true])
                : Http::response(['data' => []]),
            'graph.facebook.com/v23.0/111222333*' => Http::response(['display_phone_number' => '+1 555 000 0000', 'verified_name' => 'Test Number']),
        ]);

        $this->artisan('whatsapp:diagnostico', ['--suscribir' => true])->assertSuccessful();

        Http::assertSent(fn (SolicitudHttp $s) => $s->method() === 'POST'
            && $s->url() === 'https://graph.facebook.com/v23.0/444555666/subscribed_apps');
    }
}
