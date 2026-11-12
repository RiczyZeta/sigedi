<?php

namespace App\Services\Sprint6;

use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Integración web–WhatsApp: cuando un usuario escribe al asistente, el
 * webhook del Sprint 5 responde a Meta y, justo después, este oyente entrega
 * los avisos de cambio de estado que estaban pendientes por la ventana de
 * 24 horas. No modifica el controlador WebhookWhatsAppController.
 */
class EntregaPendientesWhatsApp
{
    public function __construct(protected NotificadorWhatsApp $notificador)
    {
    }

    public function handle(RequestHandled $evento): void
    {
        $solicitud = $evento->request;
        $respuesta = $evento->response;

        if (! $solicitud->isMethod('POST')) {
            return;
        }

        $ruta = trim((string) config('sigedi.whatsapp.ruta_webhook', 'webhook/whatsapp'), '/');
        if (! $solicitud->is($ruta)) {
            return;
        }

        // Solo si el webhook aceptó la notificación (firma válida, Sprint 5 · RNF02)
        $estado = $respuesta->getStatusCode();
        if ($estado < 200 || $estado >= 300) {
            return;
        }

        $remitentes = self::remitentes((string) $solicitud->getContent());
        if ($remitentes === []) {
            return;
        }

        app()->terminating(function () use ($remitentes) {
            foreach ($remitentes as $numero) {
                try {
                    $this->notificador->alEscribirUsuario($numero);
                } catch (Throwable $e) {
                    Log::warning('SIGEDI WhatsApp: no se entregaron los avisos pendientes', ['error' => $e->getMessage()]);
                }
            }
        });
    }

    /** @return list<string> Números (wa_id) de los mensajes entrantes del payload de Meta. */
    public static function remitentes(string $json): array
    {
        $datos = json_decode($json, true);
        if (! is_array($datos)) {
            return [];
        }

        $numeros = [];
        foreach ((array) ($datos['entry'] ?? []) as $entrada) {
            foreach ((array) ($entrada['changes'] ?? []) as $cambio) {
                foreach ((array) data_get($cambio, 'value.messages', []) as $mensaje) {
                    if (is_array($mensaje) && ! empty($mensaje['from'])) {
                        $numeros[] = (string) $mensaje['from'];
                    }
                }
            }
        }

        return array_values(array_unique($numeros));
    }
}
