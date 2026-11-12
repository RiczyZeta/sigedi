<?php

namespace App\Services\Sprint6;

use App\Support\Sprint6\ErroresWhatsApp;
use App\Support\Sprint6\Formato;
use App\Support\Sprint6\ResultadoEnvio;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Envío de mensajes salientes del Sprint 6 por WhatsApp Cloud API (Graph API).
 *
 * Reutiliza las credenciales del Sprint 5 (.env WHATSAPP_*). Si Meta responde
 * con el error 131031 (cuenta bloqueada) se activa una pausa temporal para no
 * insistir con envíos que serán rechazados, y el diagnóstico del canal
 * consulta el campo health_status para conocer la causa.
 */
class MensajeroWhatsApp
{
    public const CLAVE_BLOQUEO = 'sigedi:whatsapp:bloqueo';
    public const CLAVE_SALUD = 'sigedi:whatsapp:salud';

    public function token(): ?string
    {
        return $this->primero([
            config('sigedi.whatsapp.token'),
            config('services.whatsapp.token'),
            config('services.whatsapp.access_token'),
            config('services.whatsapp.permanent_token'),
        ]);
    }

    public function phoneNumberId(): ?string
    {
        return $this->primero([
            config('sigedi.whatsapp.phone_number_id'),
            config('services.whatsapp.phone_number_id'),
            config('services.whatsapp.phone_id'),
            config('services.whatsapp.numero_id'),
        ]);
    }

    public function wabaId(): ?string
    {
        return $this->primero([
            config('sigedi.whatsapp.waba_id'),
            config('services.whatsapp.business_account_id'),
            config('services.whatsapp.waba_id'),
        ]);
    }

    public function version(): string
    {
        $v = (string) ($this->primero([config('sigedi.whatsapp.version'), config('services.whatsapp.version')]) ?? 'v23.0');

        return str_starts_with($v, 'v') ? $v : 'v'.$v;
    }

    public function configurado(): bool
    {
        return $this->token() !== null && $this->phoneNumberId() !== null;
    }

    /** @return array<string, string> Datos de configuración sin revelar secretos. */
    public function resumenConfiguracion(): array
    {
        $token = $this->token();

        return [
            'token' => $token ? 'Configurado ('.Formato::enmascarar($token).', '.strlen($token).' caracteres)' : 'No configurado',
            'phone_number_id' => $this->phoneNumberId() ? Formato::enmascarar($this->phoneNumberId()) : 'No configurado',
            'waba_id' => $this->wabaId() ? Formato::enmascarar($this->wabaId()) : 'No configurado (opcional)',
            'version' => $this->version(),
            'webhook' => url((string) config('sigedi.whatsapp.ruta_webhook', 'webhook/whatsapp')),
        ];
    }

    // ------------------------------------------------------------------
    // Números
    // ------------------------------------------------------------------

    /** Formato internacional sin «+»: 910118188 → 51910118188. */
    public static function normalizarNumero(?string $numero, ?string $prefijo = null): ?string
    {
        $digitos = preg_replace('/\D+/', '', (string) $numero) ?? '';
        if ($digitos === '') {
            return null;
        }
        if (str_starts_with($digitos, '00')) {
            $digitos = substr($digitos, 2);
        }

        $prefijo ??= (string) config('sigedi.whatsapp.prefijo_pais', '51');
        if (strlen($digitos) === 9 && str_starts_with($digitos, '9') && $prefijo !== '') {
            return $prefijo.$digitos;
        }

        return strlen($digitos) >= 8 ? $digitos : null;
    }

    /** Últimos nueve dígitos (misma regla de identificación del Sprint 5, HU19). */
    public static function ultimosNueve(?string $numero): string
    {
        return substr(preg_replace('/\D+/', '', (string) $numero) ?? '', -9);
    }

    // ------------------------------------------------------------------
    // Bloqueo temporal (error 131031 / 368)
    // ------------------------------------------------------------------

    /** @return array{codigo:string, detalle:string, desde:string}|null */
    public function bloqueoActivo(): ?array
    {
        $b = Cache::get(self::CLAVE_BLOQUEO);

        return is_array($b) ? $b : null;
    }

    public function marcarBloqueo(string $codigo, string $detalle): void
    {
        $minutos = max(5, (int) config('sigedi.notificaciones.pausa_bloqueo_minutos', 30));
        Cache::put(self::CLAVE_BLOQUEO, [
            'codigo' => $codigo,
            'detalle' => mb_substr($detalle, 0, 300),
            'desde' => now()->format('d/m/Y H:i'),
        ], now()->addMinutes($minutos));
    }

    public function liberarBloqueo(): void
    {
        Cache::forget(self::CLAVE_BLOQUEO);
    }

    // ------------------------------------------------------------------
    // Envío
    // ------------------------------------------------------------------

    public function enviarTexto(string $numero, string $texto): ResultadoEnvio
    {
        $destino = self::normalizarNumero($numero);
        if ($destino === null) {
            return ResultadoEnvio::error('sin_numero', ErroresWhatsApp::explicar('sin_numero'));
        }

        return $this->publicar([
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $destino,
            'type' => 'text',
            'text' => ['preview_url' => false, 'body' => mb_substr($texto, 0, 4000)],
        ]);
    }

    /** Plantilla aprobada por Meta (solo si se configura SIGEDI_WA_PLANTILLA_ESTADO). */
    public function enviarPlantilla(string $numero, string $nombre, string $idioma, array $parametros = []): ResultadoEnvio
    {
        $destino = self::normalizarNumero($numero);
        if ($destino === null) {
            return ResultadoEnvio::error('sin_numero', ErroresWhatsApp::explicar('sin_numero'));
        }

        $plantilla = ['name' => $nombre, 'language' => ['code' => $idioma]];
        if ($parametros !== []) {
            $plantilla['components'] = [[
                'type' => 'body',
                'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => mb_substr((string) $p, 0, 200)], array_values($parametros)),
            ]];
        }

        return $this->publicar([
            'messaging_product' => 'whatsapp',
            'to' => $destino,
            'type' => 'template',
            'template' => $plantilla,
        ]);
    }

    protected function publicar(array $cuerpo): ResultadoEnvio
    {
        if (! $this->configurado()) {
            return ResultadoEnvio::error('sin_configuracion', ErroresWhatsApp::explicar('sin_configuracion'));
        }

        $url = $this->urlBase().'/'.$this->phoneNumberId().'/messages';

        try {
            $respuesta = Http::withToken((string) $this->token())
                ->acceptJson()
                ->timeout(max(3, (int) config('sigedi.whatsapp.timeout', 10)))
                ->post($url, $cuerpo);
        } catch (Throwable $e) {
            Log::warning('SIGEDI WhatsApp: sin conexión con la Graph API', ['error' => $e->getMessage()]);

            return ResultadoEnvio::error('conexion', ErroresWhatsApp::explicar('conexion'));
        }

        if ($respuesta->successful()) {
            $this->liberarBloqueo();

            return ResultadoEnvio::ok((string) ($respuesta->json('messages.0.id') ?? ''));
        }

        $codigo = (string) ($respuesta->json('error.code') ?? $respuesta->status());
        $detalle = (string) ($respuesta->json('error.error_data.details') ?: $respuesta->json('error.message') ?: 'HTTP '.$respuesta->status());

        if (ErroresWhatsApp::esBloqueo($codigo)) {
            $this->marcarBloqueo($codigo, $detalle);
        }

        // Nunca se registra el número completo en el log (Sprint 5, HU19)
        Log::warning('SIGEDI WhatsApp: Meta rechazó el envío', [
            'codigo' => $codigo,
            'detalle' => $detalle,
            'destino' => Formato::enmascarar((string) ($cuerpo['to'] ?? ''), 3),
        ]);

        return ResultadoEnvio::error($codigo, $detalle);
    }

    // ------------------------------------------------------------------
    // Diagnóstico: GET /{id}?fields=health_status
    // ------------------------------------------------------------------

    /** @return array<string, mixed> */
    public function estadoSalud(): array
    {
        $resultado = ['ok' => true, 'consultado' => now()->format('d/m/Y H:i'), 'nodos' => [], 'mensaje' => null];

        if (! $this->configurado()) {
            $resultado['ok'] = false;
            $resultado['mensaje'] = ErroresWhatsApp::explicar('sin_configuracion');
            Cache::put(self::CLAVE_SALUD, $resultado, now()->addDay());

            return $resultado;
        }

        $nodos = array_filter([
            'Número de WhatsApp Business' => $this->phoneNumberId(),
            'Cuenta de WhatsApp Business (WABA)' => $this->wabaId(),
        ]);

        $disponible = true;
        foreach ($nodos as $nombre => $id) {
            try {
                $r = Http::withToken((string) $this->token())
                    ->acceptJson()
                    ->timeout(max(3, (int) config('sigedi.whatsapp.timeout', 10)))
                    ->get($this->urlBase().'/'.$id, ['fields' => 'health_status']);
            } catch (Throwable $e) {
                $resultado['ok'] = false;
                $resultado['nodos'][] = ['nombre' => $nombre, 'estado' => 'SIN CONEXIÓN', 'error' => ErroresWhatsApp::explicar('conexion'), 'entidades' => []];
                $disponible = false;
                continue;
            }

            if (! $r->successful()) {
                $codigo = (string) ($r->json('error.code') ?? $r->status());
                $resultado['ok'] = false;
                $resultado['nodos'][] = [
                    'nombre' => $nombre,
                    'estado' => 'ERROR '.$codigo,
                    'error' => ErroresWhatsApp::explicar($codigo).' Detalle de Meta: '.($r->json('error.message') ?? 'sin detalle'),
                    'entidades' => [],
                ];
                $disponible = false;
                continue;
            }

            $salud = (array) ($r->json('health_status') ?? []);
            $estado = (string) ($salud['can_send_message'] ?? 'DESCONOCIDO');
            if ($estado !== 'AVAILABLE') {
                $disponible = false;
            }

            $resultado['nodos'][] = [
                'nombre' => $nombre,
                'estado' => $estado,
                'error' => null,
                'entidades' => array_map(fn ($e) => [
                    'tipo' => (string) ($e['entity_type'] ?? ''),
                    'id' => Formato::enmascarar((string) ($e['id'] ?? '')),
                    'estado' => (string) ($e['can_send_message'] ?? ''),
                    'info' => array_values((array) ($e['additional_info'] ?? [])),
                    'errores' => array_map(fn ($er) => [
                        'codigo' => $er['error_code'] ?? null,
                        'descripcion' => (string) ($er['error_description'] ?? ''),
                        'solucion' => (string) ($er['possible_solution'] ?? ''),
                    ], (array) ($e['errors'] ?? [])),
                ], (array) ($salud['entities'] ?? [])),
            ];
        }

        if ($disponible && $resultado['nodos'] !== []) {
            $this->liberarBloqueo();
        }

        $resultado['disponible'] = $disponible;
        Cache::put(self::CLAVE_SALUD, $resultado, now()->addDay());

        return $resultado;
    }

    public function ultimoDiagnostico(): ?array
    {
        $d = Cache::get(self::CLAVE_SALUD);

        return is_array($d) ? $d : null;
    }

    protected function urlBase(): string
    {
        return rtrim((string) config('sigedi.whatsapp.graph_url', 'https://graph.facebook.com'), '/').'/'.$this->version();
    }

    /** @param list<mixed> $valores */
    protected function primero(array $valores): ?string
    {
        foreach ($valores as $v) {
            if (is_scalar($v) && trim((string) $v) !== '') {
                return trim((string) $v);
            }
        }

        return null;
    }
}
