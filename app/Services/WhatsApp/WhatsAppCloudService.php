<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * HU17: envío de mensajes de texto mediante la Graph API de Meta.
 * Las respuestas se envían dentro de la ventana de 24 horas que abre el usuario
 * al escribir, por lo que no se usan plantillas con costo (Tabla 14).
 */
class WhatsAppCloudService
{
    public function enviarTexto(string $numeroDestino, string $texto): bool
    {
        $config = (array) config('services.whatsapp');

        if (empty($config['token']) || empty($config['phone_number_id'])) {
            Log::warning('WhatsApp: faltan WHATSAPP_TOKEN o WHATSAPP_PHONE_NUMBER_ID en el .env.');

            return false;
        }

        $version = $config['api_version'] ?? $config['graph_version'] ?? 'v23.0';
        $url = sprintf('https://graph.facebook.com/%s/%s/messages', $version, $config['phone_number_id']);

        try {
            $respuesta = Http::withToken($config['token'])
                ->acceptJson()
                ->timeout(10)
                ->connectTimeout(5)
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $numeroDestino,
                    'type' => 'text',
                    'text' => ['preview_url' => false, 'body' => mb_substr($texto, 0, 4096)],
                ]);
        } catch (Throwable $e) {
            Log::error('WhatsApp: no se pudo conectar con Meta.', ['destino' => '***'.substr($numeroDestino, -3), 'error' => $e->getMessage()]);

            return false;
        }

        if ($respuesta->failed()) {
            Log::error('WhatsApp: Meta rechazó el envío del mensaje.', [
                'destino' => '***'.substr($numeroDestino, -3),
                'estado' => $respuesta->status(),
                'error' => $respuesta->json('error.message'),
            ]);

            return false;
        }

        return true;
    }
}
