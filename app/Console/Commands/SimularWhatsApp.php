<?php

namespace App\Console\Commands;

use App\Models\WhatsappMensaje;
use App\Services\WhatsApp\AsistenteWhatsApp;
use Illuminate\Console\Command;

/**
 * Prueba el asistente sin depender de Meta: procesa el mensaje como si lo hubiera escrito el número indicado.
 * Uso:  php artisan whatsapp:simular 987654321 "estado de DIS-0001"
 * Usa la base de datos y Gemini reales, pero no envía nada por WhatsApp.
 */
class SimularWhatsApp extends Command
{
    protected $signature = 'whatsapp:simular {telefono : Número registrado en SIGEDI (9 dígitos)} {mensaje : Texto que escribiría el usuario}';

    protected $description = 'Simula un mensaje de WhatsApp para probar el asistente sin Meta';

    public function handle(AsistenteWhatsApp $asistente): int
    {
        $resultado = $asistente->procesar((string) $this->argument('telefono'), (string) $this->argument('mensaje'));

        WhatsappMensaje::create([
            'telefono' => WhatsappMensaje::enmascarar((string) $this->argument('telefono')),
            'user_id' => $resultado['usuario']?->id,
            'texto' => mb_substr((string) $this->argument('mensaje'), 0, 500),
            'respuesta' => mb_substr($resultado['respuesta'], 0, 1000),
            'intencion' => $resultado['intencion'],
            'interprete' => $resultado['interprete'],
            'estado_envio' => 'simulado',
        ]);

        $this->components->twoColumnDetail('Usuario', $resultado['usuario']?->name ?? '(número no registrado)');
        $this->components->twoColumnDetail('Intención', $resultado['intencion']);
        $this->components->twoColumnDetail('Intérprete', $resultado['interprete']);
        $this->newLine();
        $this->line($resultado['respuesta']);

        return self::SUCCESS;
    }
}
