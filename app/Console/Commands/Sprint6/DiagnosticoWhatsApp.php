<?php

namespace App\Console\Commands\Sprint6;

use App\Models\NotificacionWhatsApp;
use App\Services\Sprint6\EsquemaSigedi;
use App\Services\Sprint6\MensajeroWhatsApp;
use App\Support\Sprint6\ErroresWhatsApp;
use Illuminate\Console\Command;

/**
 * Diagnóstico del canal WhatsApp (error 131031 de la semana 10):
 *
 *     php artisan whatsapp:diagnostico
 *
 * Muestra la configuración (sin secretos) y consulta a Meta el campo
 * health_status del número y de la cuenta, que indica si pueden enviar
 * mensajes (AVAILABLE, LIMITED o BLOCKED) y por qué.
 */
class DiagnosticoWhatsApp extends Command
{
    protected $signature = 'whatsapp:diagnostico';

    protected $description = 'Consulta a Meta el estado del número de WhatsApp de SIGEDI (health_status) y explica los errores';

    public function handle(MensajeroWhatsApp $mensajero): int
    {
        $this->components->info('SIGEDI · Diagnóstico del canal WhatsApp');

        foreach ($mensajero->resumenConfiguracion() as $clave => $valor) {
            $this->components->twoColumnDetail(match ($clave) {
                'token' => 'Token de acceso',
                'phone_number_id' => 'ID del número',
                'waba_id' => 'ID de la cuenta (WABA)',
                'version' => 'Versión de la Graph API',
                'webhook' => 'URL del webhook',
                default => $clave,
            }, $valor);
        }

        $bloqueo = $mensajero->bloqueoActivo();
        $this->components->twoColumnDetail('Pausa por bloqueo', $bloqueo ? '<fg=red>Sí: error '.$bloqueo['codigo'].' desde '.$bloqueo['desde'].'</>' : '<fg=green>No</>');

        if (EsquemaSigedi::tabla('whatsapp_notificaciones')) {
            $fallidas = NotificacionWhatsApp::query()->where('estado_envio', NotificacionWhatsApp::FALLIDA)->count();
            $pendientes = NotificacionWhatsApp::query()->where('estado_envio', NotificacionWhatsApp::PENDIENTE)->count();
            $this->components->twoColumnDetail('Avisos fallidos / pendientes', $fallidas.' / '.$pendientes);
        }

        if (! $mensajero->configurado()) {
            $this->components->error(ErroresWhatsApp::explicar('sin_configuracion'));

            return self::FAILURE;
        }

        $this->newLine();
        $this->components->task('Consultando health_status en Meta', fn () => true);
        $resultado = $mensajero->estadoSalud();

        foreach ($resultado['nodos'] as $nodo) {
            $color = match ($nodo['estado']) {
                'AVAILABLE' => 'green',
                'LIMITED' => 'yellow',
                default => 'red',
            };
            $this->newLine();
            $this->components->twoColumnDetail('<options=bold>'.$nodo['nombre'].'</>', '<fg='.$color.';options=bold>'.$nodo['estado'].'</>');
            if (! empty($nodo['error'])) {
                $this->line('    <fg=red>'.$nodo['error'].'</>');
            }
            foreach ($nodo['entidades'] as $ent) {
                $this->components->twoColumnDetail('  '.$ent['tipo'].' '.$ent['id'], $ent['estado']);
                foreach ($ent['errores'] as $er) {
                    $this->line('      <fg=red>• '.$er['codigo'].' — '.$er['descripcion'].'</>');
                    if ($er['solucion'] !== '') {
                        $this->line('        Solución sugerida por Meta: '.$er['solucion']);
                    }
                }
                foreach ($ent['info'] as $info) {
                    $this->line('      <fg=yellow>• '.$info.'</>');
                }
            }
        }

        $this->newLine();
        if (! empty($resultado['disponible'])) {
            $this->components->info('El canal puede enviar mensajes (AVAILABLE). Ejecute «php artisan whatsapp:reintentar --todas» para enviar los avisos pendientes.');

            return self::SUCCESS;
        }

        $this->components->warn('El canal tiene restricciones. Pasos recomendados para el error 131031:');
        $this->components->bulletList([
            'Business Support Home (business.facebook.com › Calidad de la cuenta): si figura una infracción, «Solicitar revisión».',
            'Si no figura infracción: revise el PIN de verificación en dos pasos del número (desactívelo, vuelva a registrar el número y cree un PIN nuevo).',
            'Complete la verificación del negocio en el Centro de seguridad y evite ráfagas de mensajes de prueba.',
            'Si continúa, abra un caso en Meta Direct Support con el ID de la cuenta, el número y el código 131031.',
            'Mientras tanto, demuestre el asistente con el simulador: SIGEDI › Reportes › Canal WhatsApp.',
        ]);

        return self::FAILURE;
    }
}
