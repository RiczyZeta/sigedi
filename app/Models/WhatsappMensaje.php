<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** HU18 / HU20 - Mensaje atendido por el asistente (para el panel «Asistente» y el monitoreo). */
class WhatsappMensaje extends Model
{
    /** Estados del envío de la respuesta. */
    public const PROCESANDO = 'procesando';

    public const ENVIADO = 'enviado';

    public const ERROR = 'error';

    public const SIMULADO = 'simulado';

    protected $table = 'whatsapp_mensajes';

    protected $fillable = ['wa_message_id', 'telefono', 'user_id', 'texto', 'respuesta', 'intencion', 'interprete', 'estado_envio'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** ***321: el número completo no se guarda ni se muestra. */
    public static function enmascarar(string $numero): string
    {
        $digitos = preg_replace('/\D+/', '', $numero);

        return '***'.substr($digitos, -3);
    }
}
