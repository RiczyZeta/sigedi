<?php

namespace App\Providers;

use App\Observers\Sprint6\NotificarCambioEstadoIncidencia;
use App\Services\Sprint6\BaseConocimiento;
use App\Services\Sprint6\EntregaPendientesWhatsApp;
use App\Services\Sprint6\MensajeroWhatsApp;
use App\Services\Sprint6\NotificadorWhatsApp;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * SIGEDI · Sprint 6
 *
 *  - Carga routes/sprint6.php (no es necesario modificar routes/web.php).
 *  - HU22: observa el cambio de estado de las incidencias.
 *  - Integración web–WhatsApp: entrega avisos pendientes cuando el usuario
 *    escribe al asistente.
 *  - Programa el respaldo diario (RNF05) y el reintento de notificaciones.
 *
 * Se registra en bootstrap/providers.php con:  php artisan sigedi:instalar-sprint6
 */
class Sprint6ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MensajeroWhatsApp::class);
        $this->app->singleton(NotificadorWhatsApp::class);
        $this->app->singleton(BaseConocimiento::class);
    }

    public function boot(): void
    {
        if (! $this->app->routesAreCached() && is_file(base_path('routes/sprint6.php'))) {
            Route::middleware('web')->group(base_path('routes/sprint6.php'));
        }

        if (class_exists(\App\Models\Incidencia::class)) {
            \App\Models\Incidencia::observe(NotificarCambioEstadoIncidencia::class);
        }

        Event::listen(RequestHandled::class, [EntregaPendientesWhatsApp::class, 'handle']);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            if (config('sigedi.respaldo.habilitado', true)) {
                $schedule->command('sigedi:respaldo')
                    ->dailyAt((string) config('sigedi.respaldo.hora', '13:00'))
                    ->withoutOverlapping();
            }

            $schedule->command('whatsapp:reintentar')
                ->everyThirtyMinutes()
                ->withoutOverlapping();
        });
    }
}
