<?php

namespace App\Observers\Sprint6;

use App\Services\Sprint6\NotificadorWhatsApp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * HU22 · Observa el modelo Incidencia del Sprint 3 y, cuando cambia el campo
 * «estado», registra y envía el aviso por WhatsApp al solicitante.
 *
 * Convive con el Observer de la bitácora del Sprint 4 y no modifica el
 * controlador de incidencias.
 */
class NotificarCambioEstadoIncidencia
{
    public function updated(Model $incidencia): void
    {
        if (! $incidencia->wasChanged('estado')) {
            return;
        }

        try {
            app(NotificadorWhatsApp::class)->registrarCambioEstado(
                $incidencia,
                $this->texto($incidencia->getOriginal('estado')),
                $this->texto($incidencia->getAttribute('estado'))
            );
        } catch (Throwable $e) {
            // Un problema con WhatsApp nunca debe impedir el cambio de estado
            Log::warning('SIGEDI WhatsApp: no se pudo registrar la notificación de cambio de estado', [
                'incidencia_id' => $incidencia->getKey(),
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function texto(mixed $valor): ?string
    {
        if ($valor instanceof \BackedEnum) {
            return (string) $valor->value;
        }
        if ($valor instanceof \UnitEnum) {
            return $valor->name;
        }

        return $valor === null ? null : (string) $valor;
    }
}
