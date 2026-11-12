<?php

namespace App\Http\Controllers;

use App\Models\WhatsappMensaje;
use App\Services\WhatsApp\AsistenteWhatsApp;
use App\Services\WhatsApp\WhatsAppCloudService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * HU17: conexión de SIGEDI con WhatsApp Business Cloud API.
 *
 * GET  /webhook/whatsapp  -> verificación del webhook por Meta.
 * POST /webhook/whatsapp  -> recepción de mensajes (firma validada por VerificarFirmaMeta).
 */
class WhatsAppWebhookController extends Controller
{
    public function __construct(
        private AsistenteWhatsApp $asistente,
        private WhatsAppCloudService $whatsapp,
    ) {}

    /** Meta envía hub.mode, hub.verify_token y hub.challenge (PHP los recibe con "_"). */
    public function verificar(Request $request)
    {
        $tokenConfigurado = (string) config('services.whatsapp.verify_token');

        if ($request->query('hub_mode') === 'subscribe'
            && $tokenConfigurado !== ''
            && hash_equals($tokenConfigurado, (string) $request->query('hub_verify_token'))) {
            // Se devuelve el challenge tal cual, en texto plano.
            return response((string) $request->query('hub_challenge'), 200)
                ->header('Content-Type', 'text/plain');
        }

        return response('Token de verificación no válido.', 403);
    }

    /** Siempre responde 200 para que Meta no reenvíe la notificación. */
    public function recibir(Request $request)
    {
        foreach ((array) $request->input('entry', []) as $entrada) {
            foreach ((array) ($entrada['changes'] ?? []) as $cambio) {
                $valor = $cambio['value'] ?? [];

                // Las notificaciones de estado (enviado, entregado, leído) no requieren respuesta,
                // pero si Meta no pudo entregar una respuesta, se deja constancia del motivo en el log.
                foreach ((array) ($valor['statuses'] ?? []) as $estado) {
                    if (is_array($estado)) {
                        $this->registrarEstado($estado);
                    }
                }

                foreach ((array) ($valor['messages'] ?? []) as $mensaje) {
                    if (is_array($mensaje)) {
                        $this->procesarMensaje($mensaje);
                    }
                }
            }
        }

        return response()->json(['estado' => 'recibido']);
    }

    private function procesarMensaje(array $mensaje): void
    {
        $id = mb_substr((string) ($mensaje['id'] ?? ''), 0, 128);
        $numero = (string) ($mensaje['from'] ?? '');

        if ($id === '' || $numero === '') {
            return;
        }

        $tipo = (string) ($mensaje['type'] ?? '');
        $texto = $tipo === 'text' ? (string) ($mensaje['text']['body'] ?? '') : null;

        $registro = $this->reservar($id, $numero, $texto);

        if (! $registro) {
            return;   // Meta reenvió un mensaje que ya se atendió.
        }

        try {
            $resultado = $this->asistente->procesar($numero, $texto);

            $enviado = $this->whatsapp->enviarTexto($numero, $resultado['respuesta']);

            $registro->update([
                'user_id' => $resultado['usuario']?->id,
                'respuesta' => mb_substr($resultado['respuesta'], 0, 1000),
                'intencion' => $resultado['intencion'],
                'interprete' => $resultado['interprete'],
                'estado_envio' => $enviado ? WhatsappMensaje::ENVIADO : WhatsappMensaje::ERROR,
            ]);

            Log::info('Asistente WhatsApp: mensaje atendido.', [
                'numero' => $registro->telefono,
                'intencion' => $resultado['intencion'],
                'interprete' => $resultado['interprete'],
                'envio' => $registro->estado_envio,
            ]);
        } catch (Throwable $e) {
            Log::error('Webhook WhatsApp: error al procesar el mensaje.', ['id' => $id, 'error' => $e->getMessage()]);

            $registro->update(['estado_envio' => WhatsappMensaje::ERROR]);
        }
    }

    /** Meta informa aquí si la respuesta no llegó al celular (código y motivo del error). */
    private function registrarEstado(array $estado): void
    {
        if (($estado['status'] ?? '') !== 'failed') {
            return;
        }

        $error = (array) (($estado['errors'] ?? [])[0] ?? []);

        Log::warning('WhatsApp: Meta no pudo entregar la respuesta.', [
            'destino' => WhatsappMensaje::enmascarar((string) ($estado['recipient_id'] ?? '')),
            'codigo' => $error['code'] ?? null,
            'motivo' => $error['title'] ?? null,
            'detalle' => $error['error_data']['details'] ?? ($error['message'] ?? null),
        ]);
    }

    /**
     * Reserva el identificador del mensaje (wa_message_id, único) ANTES de procesarlo.
     * Si ya existe, el mensaje se atendió antes y devuelve null. El número se guarda enmascarado.
     */
    private function reservar(string $id, string $numero, ?string $texto): ?WhatsappMensaje
    {
        if (WhatsappMensaje::where('wa_message_id', $id)->exists()) {
            return null;
        }

        try {
            return WhatsappMensaje::create([
                'wa_message_id' => $id,
                'telefono' => WhatsappMensaje::enmascarar($numero),
                'texto' => $texto === null ? null : mb_substr($texto, 0, 500),
                'estado_envio' => WhatsappMensaje::PROCESANDO,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Dos reenvíos llegaron al mismo tiempo: el otro ya lo está atendiendo.
            return null;
        }
    }
}
