<?php

namespace App\Services\Sprint6;

use App\Models\NotificacionWhatsApp;
use App\Support\Sprint6\Catalogo;
use App\Support\Sprint6\ErroresWhatsApp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * HU22 · «Cada cambio de estado de la incidencia envía una notificación al
 * número del solicitante».
 *
 * Reglas de envío (costo S/ 0.00):
 *  - Se envía un mensaje de texto libre. Si Meta responde 131047 (pasaron más
 *    de 24 h desde el último mensaje del usuario), el aviso queda «pendiente» y
 *    se entrega automáticamente la próxima vez que el usuario escriba al
 *    asistente, cuando la ventana de atención vuelve a abrirse.
 *  - Si la cuenta está bloqueada (131031) el aviso queda «fallida» y se
 *    reintenta con espera creciente (php artisan whatsapp:reintentar).
 *  - El cambio de estado en el sistema web nunca se detiene por un error de
 *    WhatsApp: el envío se hace después de responder al navegador.
 */
class NotificadorWhatsApp
{
    public function __construct(protected MensajeroWhatsApp $mensajero)
    {
    }

    public function registrarCambioEstado(Model $incidencia, ?string $anterior, ?string $nuevo): ?NotificacionWhatsApp
    {
        if (! config('sigedi.notificaciones.habilitadas', true) || ! EsquemaSigedi::tabla('whatsapp_notificaciones')) {
            return null;
        }

        $solicitanteId = $incidencia->getAttribute('solicitante_id');
        if (! $solicitanteId) {
            return null;
        }

        $notificacion = NotificacionWhatsApp::create([
            'incidencia_id' => $incidencia->getKey(),
            'user_id' => $solicitanteId,
            'tipo' => 'cambio_estado',
            'estado_anterior' => $anterior !== null ? mb_substr($anterior, 0, 30) : null,
            'estado_nuevo' => $nuevo !== null ? mb_substr($nuevo, 0, 30) : null,
            'mensaje' => $this->construirMensaje($incidencia, $anterior, $nuevo),
            'estado_envio' => NotificacionWhatsApp::PENDIENTE,
        ]);

        $this->programarEnvio($notificacion);

        return $notificacion;
    }

    /**
     * En el navegador el envío ocurre después de responder (no demora la pantalla).
     * En las pruebas se procesa de inmediato. Desde la consola (seeders, tinker)
     * no se envía nada, para no escribir a números reales con datos de ejemplo.
     */
    public function programarEnvio(NotificacionWhatsApp $notificacion): void
    {
        if (app()->runningUnitTests()) {
            $this->intentarEnvio($notificacion);

            return;
        }

        if (app()->runningInConsole()) {
            if (config('sigedi.notificaciones.enviar_desde_consola', false)) {
                $this->intentarEnvio($notificacion);
            } else {
                $this->marcar($notificacion, NotificacionWhatsApp::OMITIDA, 'consola', ErroresWhatsApp::explicar('consola'));
            }

            return;
        }

        $id = $notificacion->getKey();
        app()->terminating(function () use ($id) {
            try {
                $n = NotificacionWhatsApp::find($id);
                if ($n) {
                    $this->intentarEnvio($n);
                }
            } catch (Throwable $e) {
                Log::warning('SIGEDI WhatsApp: no se pudo procesar la notificación', ['id' => $id, 'error' => $e->getMessage()]);
            }
        });
    }

    public function intentarEnvio(NotificacionWhatsApp $n, bool $manual = false): NotificacionWhatsApp
    {
        if ($n->estado_envio === NotificacionWhatsApp::ENVIADA) {
            return $n;
        }

        $usuario = $n->user_id ? DB::table('users')->where('id', $n->user_id)->first() : null;
        if (! $usuario || trim((string) ($usuario->whatsapp ?? '')) === '') {
            return $this->marcar($n, NotificacionWhatsApp::OMITIDA, 'sin_numero', ErroresWhatsApp::explicar('sin_numero'));
        }
        if (property_exists($usuario, 'activo') && ! (bool) $usuario->activo) {
            return $this->marcar($n, NotificacionWhatsApp::OMITIDA, 'usuario_inactivo', ErroresWhatsApp::explicar('usuario_inactivo'));
        }
        if (! $this->puedeEnviar()) {
            return $this->marcar($n, NotificacionWhatsApp::PENDIENTE, 'pruebas', ErroresWhatsApp::explicar('pruebas'));
        }
        if (! $this->mensajero->configurado()) {
            return $this->marcar($n, NotificacionWhatsApp::PENDIENTE, 'sin_configuracion', ErroresWhatsApp::explicar('sin_configuracion'));
        }

        $bloqueo = $this->mensajero->bloqueoActivo();
        if (! $manual && $bloqueo) {
            return $this->marcar($n, NotificacionWhatsApp::FALLIDA, $bloqueo['codigo'],
                'No se intentó: el canal está en pausa desde el '.$bloqueo['desde'].'. '.ErroresWhatsApp::explicar($bloqueo['codigo']));
        }

        $resultado = $this->mensajero->enviarTexto((string) $usuario->whatsapp, (string) $n->mensaje);
        $n->intentos = (int) $n->intentos + 1;
        $n->ultimo_intento_at = now();

        if ($resultado->exito) {
            $n->forceFill([
                'estado_envio' => NotificacionWhatsApp::ENVIADA,
                'wa_message_id' => $resultado->waMessageId,
                'enviada_at' => now(),
                'codigo_error' => null,
                'detalle_error' => null,
            ])->save();

            return $n;
        }

        if (ErroresWhatsApp::esVentanaCerrada($resultado->codigo)) {
            $plantilla = config('sigedi.whatsapp.plantilla_estado');
            if ($plantilla) {
                $conPlantilla = $this->mensajero->enviarPlantilla(
                    (string) $usuario->whatsapp,
                    (string) $plantilla,
                    (string) config('sigedi.whatsapp.plantilla_idioma', 'es'),
                    [$this->codigoIncidencia($n->incidencia_id), Catalogo::etiquetaEstadoIncidencia($n->estado_nuevo)]
                );
                if ($conPlantilla->exito) {
                    $n->forceFill([
                        'estado_envio' => NotificacionWhatsApp::ENVIADA,
                        'wa_message_id' => $conPlantilla->waMessageId,
                        'enviada_at' => now(),
                        'codigo_error' => null,
                        'detalle_error' => 'Enviada con plantilla (fuera de la ventana de 24 h).',
                    ])->save();

                    return $n;
                }
            }

            return $this->marcar($n, NotificacionWhatsApp::PENDIENTE, (string) $resultado->codigo,
                'Se entregará cuando el usuario vuelva a escribir al asistente (ventana de 24 h de WhatsApp).');
        }

        return $this->marcar($n, NotificacionWhatsApp::FALLIDA, (string) $resultado->codigo, (string) $resultado->detalle);
    }

    /**
     * El usuario acaba de escribir al asistente: la ventana de 24 h está abierta
     * y se le entregan sus avisos pendientes.
     */
    public function alEscribirUsuario(string $numeroWhatsApp): int
    {
        $usuario = $this->usuarioPorNumero($numeroWhatsApp);
        if (! $usuario) {
            return 0;
        }

        Cache::put('sigedi:whatsapp:ventana:'.$usuario->id, now()->toIso8601String(), now()->addHours(23)->addMinutes(50));

        return $this->entregarPendientes((int) $usuario->id);
    }

    public function entregarPendientes(int $userId): int
    {
        if (! EsquemaSigedi::tabla('whatsapp_notificaciones') || ! $this->puedeEnviar()) {
            return 0;
        }

        $enviadas = 0;
        $candidatas = NotificacionWhatsApp::query()
            ->where('user_id', $userId)
            ->whereIn('estado_envio', [NotificacionWhatsApp::PENDIENTE, NotificacionWhatsApp::FALLIDA])
            ->where('intentos', '<', $this->maxIntentos())
            ->where('created_at', '>=', now()->subDays($this->diasVigencia()))
            ->orderBy('id')
            ->limit(5)
            ->get();

        foreach ($candidatas as $n) {
            if ($n->estado_envio === NotificacionWhatsApp::FALLIDA && ! ErroresWhatsApp::esReintentable($n->codigo_error)) {
                continue;
            }
            $this->intentarEnvio($n, true);
            if ($n->estado_envio === NotificacionWhatsApp::ENVIADA) {
                $enviadas++;
            } elseif (ErroresWhatsApp::esBloqueo($n->codigo_error)) {
                break;
            }
        }

        return $enviadas;
    }

    /**
     * Reintento programado (cada 30 min) con espera creciente:
     * 30 min, 1 h, 2 h, 4 h... hasta el máximo de intentos.
     *
     * @return array{intentadas:int, enviadas:int, omitidas:int}
     */
    public function reintentar(bool $todas = false, bool $manual = false): array
    {
        $resultado = ['intentadas' => 0, 'enviadas' => 0, 'omitidas' => 0];
        if (! EsquemaSigedi::tabla('whatsapp_notificaciones')) {
            return $resultado;
        }

        if (! $manual && $this->mensajero->bloqueoActivo()) {
            return $resultado;
        }

        $estados = $todas ? [NotificacionWhatsApp::PENDIENTE, NotificacionWhatsApp::FALLIDA] : [NotificacionWhatsApp::FALLIDA];
        $candidatas = NotificacionWhatsApp::query()
            ->whereIn('estado_envio', $estados)
            ->where('intentos', '<', $this->maxIntentos())
            ->where('created_at', '>=', now()->subDays($this->diasVigencia()))
            ->orderBy('id')
            ->limit(50)
            ->get();

        foreach ($candidatas as $n) {
            if (! $todas && ! ErroresWhatsApp::esReintentable($n->codigo_error)) {
                $resultado['omitidas']++;
                continue;
            }
            if (! $manual && $n->ultimo_intento_at) {
                $espera = 30 * (2 ** max(0, $n->intentos - 1));
                if ($n->ultimo_intento_at->greaterThan(now()->subMinutes($espera))) {
                    $resultado['omitidas']++;
                    continue;
                }
            }

            $resultado['intentadas']++;
            $this->intentarEnvio($n, $manual);
            if ($n->estado_envio === NotificacionWhatsApp::ENVIADA) {
                $resultado['enviadas']++;
            } elseif (ErroresWhatsApp::esBloqueo($n->codigo_error)) {
                break;
            }
        }

        return $resultado;
    }

    public function construirMensaje(Model $incidencia, ?string $anterior, ?string $nuevo): string
    {
        $codigo = (string) ($incidencia->getAttribute('codigo') ?: 'Incidencia #'.$incidencia->getKey());

        $equipo = '';
        $dispositivoId = $incidencia->getAttribute('dispositivo_id');
        if ($dispositivoId) {
            $d = DB::table('dispositivos')->where('id', $dispositivoId)->first();
            if ($d) {
                $equipo = trim(($d->codigo ?? $d->codigo_patrimonial ?? '').' · '.($d->tipo ?? ''), ' ·');
            }
        }

        $tecnico = null;
        $tecnicoId = $incidencia->getAttribute('tecnico_id');
        if ($tecnicoId) {
            $tecnico = DB::table('users')->where('id', $tecnicoId)->value('name');
        }

        $faseNueva = Catalogo::faseIncidencia($nuevo);
        $faseAnterior = Catalogo::faseIncidencia($anterior);

        $lineas = [
            '🔔 *SIGEDI – Actualización de tu incidencia*',
            'Código: *'.$codigo.'*',
        ];
        if ($equipo !== '') {
            $lineas[] = 'Equipo: '.$equipo;
        }
        $lineas[] = 'Estado: '.Catalogo::etiquetaEstadoIncidencia($anterior).' → *'.Catalogo::etiquetaEstadoIncidencia($nuevo).'*';
        if ($tecnico && in_array($faseNueva, ['asignada', 'en_atencion', 'resuelta', 'cerrada'], true)) {
            $lineas[] = 'Técnico: '.$tecnico;
        }

        $solucion = trim((string) $incidencia->getAttribute('solucion'));
        if ($solucion !== '' && in_array($faseNueva, ['resuelta', 'cerrada'], true)) {
            $lineas[] = 'Solución: '.mb_strimwidth($solucion, 0, 400, '…');
        }

        $lineas[] = '';
        $lineas[] = match (true) {
            $faseAnterior === 'resuelta' && $faseNueva === 'en_atencion' => 'Tu incidencia fue reabierta y vuelve a atención.',
            $faseNueva === 'asignada' => 'Tu reporte ya tiene un técnico responsable.',
            $faseNueva === 'en_atencion' => 'El técnico está atendiendo la falla.',
            $faseNueva === 'resuelta' => 'Se registró la solución. Si la falla continúa, avísalo al área de Cómputo/TI.',
            $faseNueva === 'cerrada' => 'La incidencia fue cerrada. ¡Gracias por reportar!',
            default => 'Revisa el detalle cuando lo necesites.',
        };
        $lineas[] = 'Para consultarla escribe: '.$codigo;

        return implode("\n", $lineas);
    }

    public function usuarioPorNumero(string $numero): ?object
    {
        $ultimos = MensajeroWhatsApp::ultimosNueve($numero);
        if (strlen($ultimos) < 9) {
            return null;
        }

        return DB::table('users')
            ->whereNotNull('whatsapp')
            ->get(['id', 'name', 'whatsapp', 'activo'])
            ->first(fn ($u) => MensajeroWhatsApp::ultimosNueve($u->whatsapp) === $ultimos && (bool) $u->activo);
    }

    public function puedeEnviar(): bool
    {
        return ! app()->environment('testing') || (bool) config('sigedi.notificaciones.enviar_en_pruebas', false);
    }

    protected function marcar(NotificacionWhatsApp $n, string $estado, ?string $codigo, ?string $detalle): NotificacionWhatsApp
    {
        $n->forceFill([
            'estado_envio' => $estado,
            'codigo_error' => $codigo !== null ? mb_substr($codigo, 0, 20) : null,
            'detalle_error' => $detalle !== null ? mb_substr($detalle, 0, 500) : null,
        ])->save();

        return $n;
    }

    protected function codigoIncidencia(?int $id): string
    {
        return $id ? (string) (DB::table('incidencias')->where('id', $id)->value('codigo') ?? '#'.$id) : '';
    }

    protected function maxIntentos(): int
    {
        return max(1, (int) config('sigedi.notificaciones.max_intentos', 6));
    }

    protected function diasVigencia(): int
    {
        return max(1, (int) config('sigedi.notificaciones.dias_vigencia', 7));
    }
}
