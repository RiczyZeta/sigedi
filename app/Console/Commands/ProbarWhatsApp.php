<?php

namespace App\Console\Commands;

use App\Services\WhatsApp\WhatsAppCloudService;
use Illuminate\Console\Command;

/**
 * Verifica el envío real por la Graph API de Meta.
 * Uso:  php artisan whatsapp:probar 51987654321 --mensaje="Prueba de SIGEDI"
 * El número debe estar agregado como destinatario de prueba en Meta for Developers.
 */
class ProbarWhatsApp extends Command
{
    protected $signature = 'whatsapp:probar {telefono : Número con código de país, sin +, por ejemplo 51987654321} {--mensaje= : Texto a enviar (por defecto, un mensaje de prueba)}';

    protected $description = 'Envía un mensaje de prueba por WhatsApp Cloud API';

    public function handle(WhatsAppCloudService $whatsapp): int
    {
        $config = (array) config('services.whatsapp');

        foreach (['token' => 'WHATSAPP_TOKEN', 'phone_number_id' => 'WHATSAPP_PHONE_NUMBER_ID'] as $clave => $variable) {
            if (blank($config[$clave] ?? null)) {
                $this->components->error("Falta {$variable} en el archivo .env (luego ejecuta php artisan config:clear).");

                return self::FAILURE;
            }
        }

        $destino = preg_replace('/\D+/', '', (string) $this->argument('telefono'));

        if ($whatsapp->enviarTexto($destino, (string) ($this->option('mensaje') ?: 'Prueba del asistente de SIGEDI ✅'))) {
            $this->components->info('Mensaje enviado. Revisa el chat del número de destino.');

            return self::SUCCESS;
        }

        $this->components->error('Meta rechazó el envío. Revisa storage/logs/laravel.log (token vencido, número no agregado como destinatario de prueba o ventana de 24 horas cerrada).');

        return self::FAILURE;
    }
}
