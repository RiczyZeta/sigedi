<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * HU20 - Estado del reporte de incidencia en curso para un número de WhatsApp.
 * Vence a los 30 minutos sin respuesta: una respuesta tardía no se asocia a un reporte antiguo.
 */
class WhatsappConversacion extends Model
{
    public const VIGENCIA_MINUTOS = 30;

    public const INICIO = 'inicio';

    public const ESPERAR_DISPOSITIVO = 'esperar_dispositivo';

    public const ESPERAR_DESCRIPCION = 'esperar_descripcion';

    public const CONFIRMAR_REPORTE = 'confirmar_reporte';

    protected $table = 'whatsapp_conversaciones';

    protected $fillable = ['telefono', 'user_id', 'estado', 'datos', 'expira_at'];

    protected function casts(): array
    {
        return [
            'datos' => 'array',
            'expira_at' => 'datetime',
        ];
    }

    /** Conversación vigente del número; si vencio (o no existe) comienza una nueva en «inicio». */
    public static function vigente(string $telefono, int $userId): self
    {
        $conversacion = static::firstOrNew(['telefono' => $telefono]);
        $conversacion->user_id = $userId;

        if (! $conversacion->exists || $conversacion->vencio()) {
            $conversacion->estado = self::INICIO;
            $conversacion->datos = null;
            $conversacion->expira_at = null;
        }

        return $conversacion;
    }

    public function vencio(): bool
    {
        return $this->estado !== self::INICIO && $this->expira_at !== null && $this->expira_at->isPast();
    }

    /** Pasa a otro estado, conserva los datos reunidos y renueva el plazo de 30 minutos. */
    public function avanzar(string $estado, array $datos = []): void
    {
        $this->estado = $estado;
        $this->datos = array_merge($this->datos ?? [], $datos);
        $this->expira_at = now()->addMinutes(self::VIGENCIA_MINUTOS);
        $this->save();
    }

    public function reiniciar(): void
    {
        $this->estado = self::INICIO;
        $this->datos = null;
        $this->expira_at = null;
        $this->save();
    }
}
