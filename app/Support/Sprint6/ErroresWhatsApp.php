<?php

namespace App\Support\Sprint6;

/**
 * Traducción al español de los errores de WhatsApp Cloud API y reglas de
 * reintento. Referencia: Meta for Developers › WhatsApp › Error codes.
 */
final class ErroresWhatsApp
{
    /** La cuenta no puede enviar (bloqueo o restricción de Meta). */
    public const BLOQUEO = ['131031', '368'];

    /** Pasaron más de 24 h desde el último mensaje del usuario. */
    public const VENTANA = ['131047'];

    /** Errores temporales: se reintentan automáticamente. */
    public const REINTENTABLES = ['131031', '368', '130429', '131056', '131000', '131016', '133004', 'conexion', '500', '502', '503', '504'];

    public static function explicar(?string $codigo): string
    {
        return match ((string) $codigo) {
            '131031' => 'Cuenta de WhatsApp Business bloqueada: Meta restringió la cuenta por políticas o el PIN de verificación en dos pasos no coincide. Revise Business Support Home y ejecute el diagnóstico del canal.',
            '368' => 'La cuenta fue restringida temporalmente por infringir políticas de la plataforma.',
            '131047' => 'Pasaron más de 24 horas desde el último mensaje del usuario: WhatsApp solo permite mensajes libres dentro de esa ventana.',
            '131030' => 'El número del destinatario no está en la lista de números permitidos del número de prueba (Meta for Developers › WhatsApp › Configuración de la API › Para).',
            '131026' => 'WhatsApp no pudo entregar el mensaje: el destinatario no usa WhatsApp, no aceptó los términos o tiene una versión antigua.',
            '190' => 'El token de acceso venció o no es válido. Genere nuevamente el token permanente del usuario del sistema.',
            '100' => 'Parámetro no válido: revise el identificador del número (phone number ID) y la versión de la Graph API.',
            '10', '200' => 'La aplicación no tiene permiso sobre este número. Revise los permisos whatsapp_business_messaging y whatsapp_business_management del token.',
            '130429' => 'Se alcanzó el límite de envíos de la API. Se reintentará más tarde.',
            '131056' => 'Demasiados mensajes al mismo número en poco tiempo. Se reintentará más tarde.',
            '131000', '131016', '133004' => 'Error temporal del servicio de WhatsApp. Se reintentará más tarde.',
            '133010' => 'El número de WhatsApp Business no está registrado en Cloud API.',
            'conexion' => 'No hubo conexión con graph.facebook.com (revise internet, el proxy o el firewall).',
            'sin_configuracion' => 'Faltan el token o el identificador del número de WhatsApp en el archivo .env.',
            'sin_numero' => 'El usuario no tiene un número de WhatsApp registrado en SIGEDI.',
            'usuario_inactivo' => 'El usuario está desactivado en SIGEDI.',
            'pruebas' => 'En el entorno de pruebas (php artisan test) no se envían mensajes reales.',
            'consola' => 'El cambio se hizo desde la consola (seeders o tinker), por eso no se notificó. Puede reenviarlo con el botón «Reintentar».',
            '' => 'Sin detalle.',
            default => 'Error '.$codigo.' de WhatsApp Cloud API.',
        };
    }

    public static function esBloqueo(?string $codigo): bool
    {
        return in_array((string) $codigo, self::BLOQUEO, true);
    }

    public static function esVentanaCerrada(?string $codigo): bool
    {
        return in_array((string) $codigo, self::VENTANA, true);
    }

    public static function esReintentable(?string $codigo): bool
    {
        return in_array((string) $codigo, self::REINTENTABLES, true);
    }
}
