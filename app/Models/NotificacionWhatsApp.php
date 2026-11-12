<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aviso por WhatsApp al solicitante cuando cambia el estado de su incidencia (HU22).
 *
 * @property int $id
 * @property int|null $incidencia_id
 * @property int|null $user_id
 * @property string $estado_envio  pendiente | enviada | fallida | omitida
 * @property int $intentos
 * @property string|null $codigo_error
 */
class NotificacionWhatsApp extends Model
{
    public const PENDIENTE = 'pendiente';
    public const ENVIADA = 'enviada';
    public const FALLIDA = 'fallida';
    public const OMITIDA = 'omitida';

    public const ESTADOS = [
        self::PENDIENTE => ['etiqueta' => 'Pendiente', 'badge' => 'text-bg-warning'],
        self::ENVIADA => ['etiqueta' => 'Enviada', 'badge' => 'text-bg-success'],
        self::FALLIDA => ['etiqueta' => 'Fallida', 'badge' => 'text-bg-danger'],
        self::OMITIDA => ['etiqueta' => 'Omitida', 'badge' => 'text-bg-secondary'],
    ];

    protected $table = 'whatsapp_notificaciones';

    protected $fillable = [
        'incidencia_id',
        'user_id',
        'tipo',
        'estado_anterior',
        'estado_nuevo',
        'mensaje',
        'estado_envio',
        'intentos',
        'codigo_error',
        'detalle_error',
        'wa_message_id',
        'enviada_at',
        'ultimo_intento_at',
    ];

    protected $attributes = [
        'tipo' => 'cambio_estado',
        'estado_envio' => self::PENDIENTE,
        'intentos' => 0,
    ];

    protected function casts(): array
    {
        return [
            'intentos' => 'integer',
            'enviada_at' => 'datetime',
            'ultimo_intento_at' => 'datetime',
        ];
    }

    public function destinatario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function etiquetaEstado(): string
    {
        return self::ESTADOS[$this->estado_envio]['etiqueta'] ?? ucfirst((string) $this->estado_envio);
    }

    public function badgeEstado(): string
    {
        return self::ESTADOS[$this->estado_envio]['badge'] ?? 'text-bg-light';
    }
}
