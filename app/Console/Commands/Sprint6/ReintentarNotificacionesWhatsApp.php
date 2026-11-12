<?php

namespace App\Console\Commands\Sprint6;

use App\Services\Sprint6\NotificadorWhatsApp;
use Illuminate\Console\Command;

/**
 * Reintenta los avisos de WhatsApp que fallaron por causas temporales
 * (por ejemplo, el bloqueo 131031), con espera creciente entre intentos.
 * Se programa cada 30 minutos desde Sprint6ServiceProvider.
 *
 *     php artisan whatsapp:reintentar          (automático)
 *     php artisan whatsapp:reintentar --todas  (incluye pendientes, sin espera)
 */
class ReintentarNotificacionesWhatsApp extends Command
{
    protected $signature = 'whatsapp:reintentar {--todas : Incluye los avisos pendientes y no espera entre intentos}';

    protected $description = 'Reintenta los avisos de cambio de estado por WhatsApp que quedaron fallidos o pendientes (HU22)';

    public function handle(NotificadorWhatsApp $notificador): int
    {
        $todas = (bool) $this->option('todas');
        $r = $notificador->reintentar($todas, $todas);

        $this->components->twoColumnDetail('Avisos intentados', (string) $r['intentadas']);
        $this->components->twoColumnDetail('Avisos enviados', (string) $r['enviadas']);
        $this->components->twoColumnDetail('En espera o no reintentables', (string) $r['omitidas']);

        return self::SUCCESS;
    }
}
