<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * RNF02 / HU17: acepta solo solicitudes firmadas por Meta.
 *
 * Meta firma cada notificación con HMAC-SHA256 del cuerpo, usando la clave
 * secreta de la app, y la envía en la cabecera X-Hub-Signature-256 ("sha256=<hex>").
 */
class VerificarFirmaMeta
{
    public function handle(Request $request, Closure $next): Response
    {
        $secreto = (string) config('services.whatsapp.app_secret');
        $firmaRecibida = (string) $request->header('X-Hub-Signature-256', '');

        if ($secreto === '' || ! str_starts_with($firmaRecibida, 'sha256=')) {
            Log::warning('Webhook WhatsApp: solicitud sin firma o sin clave secreta configurada.', ['ip' => $request->ip()]);

            abort(403, 'Firma no válida.');
        }

        $firmaEsperada = 'sha256='.hash_hmac('sha256', $request->getContent(), $secreto);

        if (! hash_equals($firmaEsperada, $firmaRecibida)) {
            Log::warning('Webhook WhatsApp: firma no coincide.', ['ip' => $request->ip()]);

            abort(403, 'Firma no válida.');
        }

        return $next($request);
    }
}
