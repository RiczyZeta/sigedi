<?php

namespace App\Providers;

use App\Models\Dispositivo;
use App\Models\Incidencia;
use App\Observers\DispositivoObserver;
use App\Observers\IncidenciaObserver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Sprint 4 - HU13: bitácora automática de dispositivos e incidencias.
        Dispositivo::observe(DispositivoObserver::class);
        Incidencia::observe(IncidenciaObserver::class);

        // Sprint 5 - HU17: el webhook de WhatsApp (routes/whatsapp.php) se carga con el grupo «api»:
        // sin sesión ni CSRF, porque quien llama es Meta. Si ya lo registraste en bootstrap/app.php
        // (guía de la semana 9), no se vuelve a registrar.
        $this->app->booted(function () {
            if (! Route::has('whatsapp.verificar')) {
                Route::middleware('api')->group(base_path('routes/whatsapp.php'));
            }
        });

        // Sprint 5 - En desarrollo el sistema se publica con un túnel (Cloudflare Tunnel / ngrok) que
        // reenvía las solicitudes con las cabeceras X-Forwarded-*: se confía en ellas para generar
        // direcciones https correctas (por ejemplo, la del webhook que se muestra en el panel Asistente).
        if ($this->app->environment('local')) {
            Request::setTrustedProxies(['*'], Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO);
        }
    }
}
