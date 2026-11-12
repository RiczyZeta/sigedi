<?php

namespace App\Http\Controllers;

use App\Models\Incidencia;
use App\Models\WhatsappMensaje;
use Illuminate\View\View;

/**
 * Sprint 5 - Panel «Asistente» (solo administrador): estado de la conexión con WhatsApp y Gemini,
 * indicadores de uso y últimos mensajes atendidos. Nunca muestra las claves, solo si están configuradas.
 */
class AsistenteController extends Controller
{
    public function index(): View
    {
        $whatsapp = (array) config('services.whatsapp');
        $gemini = (array) config('services.gemini');

        $conexion = [
            'WhatsApp · token de acceso' => filled($whatsapp['token'] ?? null),
            'WhatsApp · identificador del número' => filled($whatsapp['phone_number_id'] ?? null),
            'WhatsApp · token de verificación del webhook' => filled($whatsapp['verify_token'] ?? null),
            'WhatsApp · clave secreta de la app (firma)' => filled($whatsapp['app_secret'] ?? null),
            'Gemini · clave de API' => filled($gemini['key'] ?? null),
        ];

        $indicadores = [
            ['etiqueta' => 'Mensajes recibidos', 'valor' => WhatsappMensaje::count(), 'icono' => 'bi-chat-dots-fill', 'color' => 'primary'],
            ['etiqueta' => 'Recibidos hoy', 'valor' => WhatsappMensaje::whereDate('created_at', today())->count(), 'icono' => 'bi-calendar-day-fill', 'color' => 'info'],
            ['etiqueta' => 'Interpretados con Gemini', 'valor' => WhatsappMensaje::where('interprete', 'gemini')->count(), 'icono' => 'bi-stars', 'color' => 'success'],
            ['etiqueta' => 'No entendidos', 'valor' => WhatsappMensaje::where('intencion', 'desconocida')->count(), 'icono' => 'bi-question-circle-fill', 'color' => 'warning'],
            ['etiqueta' => 'Errores de envío', 'valor' => WhatsappMensaje::where('estado_envio', 'error')->count(), 'icono' => 'bi-exclamation-octagon-fill', 'color' => 'danger'],
            ['etiqueta' => 'Incidencias creadas por WhatsApp', 'valor' => Incidencia::where('canal', 'whatsapp')->count(), 'icono' => 'bi-ticket-detailed-fill', 'color' => 'secondary'],
        ];

        return view('asistente.index', [
            'conexion' => $conexion,
            'webhook' => route('whatsapp.verificar'),
            'indicadores' => $indicadores,
            'mensajes' => WhatsappMensaje::with('usuario')->latest('id')->limit(20)->get(),
        ]);
    }
}
