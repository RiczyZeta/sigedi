<?php

namespace App\Services\WhatsApp;

use App\Models\Dispositivo;
use App\Models\Incidencia;
use App\Models\Role;
use App\Models\User;
use App\Models\WhatsappConversacion;
use Closure;
use Illuminate\Support\Facades\Log;

/**
 * Asistente virtual de SIGEDI en WhatsApp.
 *
 * Semana 9  (HU17 + HU19): identifica al remitente por su número registrado.
 * Semana 10 (HU18 + HU20): consultas en lenguaje natural y reporte de incidencias con confirmación.
 *
 * Regla de diseño: la interpretación del mensaje (Interprete) puede apoyarse en Gemini, pero las
 * respuestas se arman SIEMPRE con datos de la base de datos (RNF08). Un dato inexistente se informa como tal.
 */
class AsistenteWhatsApp
{
    public const MENSAJE_RESTRINGIDO = "🔒 Acceso restringido.\n"
        ."Este número no está registrado en SIGEDI o su usuario está inactivo.\n"
        .'Si eres docente o personal de la I.E. INA 54, solicita tu registro al área de Cómputo/TI.';

    public const MENSAJE_SOLO_TEXTO = 'Por ahora solo puedo leer mensajes de texto. Escribe tu consulta, por favor.';

    /** Longitud máxima del mensaje que se procesa (límite de la capa gratuita y de privacidad). */
    public const LIMITE_MENSAJE = 1000;

    private const MINIMO_DESCRIPCION = 10;

    public function __construct(private Interprete $interprete) {}

    /** HU19: devuelve el usuario activo dueño del número o null. */
    public function identificarRemitente(string $numeroWhatsApp): ?User
    {
        $buscado = self::normalizarNumero($numeroWhatsApp);

        if ($buscado === null) {
            return null;
        }

        return User::query()
            ->with('role')
            ->where('activo', true)
            ->whereNotNull('whatsapp')
            ->get()
            ->first(fn (User $u) => self::normalizarNumero($u->whatsapp) === $buscado);
    }

    /** Texto de la respuesta (atajo de procesar()). */
    public function responder(string $numeroWhatsApp, ?string $texto): string
    {
        return $this->procesar($numeroWhatsApp, $texto)['respuesta'];
    }

    /**
     * @return array{respuesta:string, intencion:string, interprete:string, usuario:?User}
     */
    public function procesar(string $numeroWhatsApp, ?string $texto): array
    {
        $usuario = $this->identificarRemitente($numeroWhatsApp);

        if (! $usuario) {
            // Se registra el intento sin guardar el número completo.
            Log::notice('Asistente WhatsApp: número no autorizado.', ['numero' => '***'.substr($numeroWhatsApp, -3)]);

            return $this->resultado(self::MENSAJE_RESTRINGIDO, 'no_autorizado');
        }

        if ($texto === null || trim($texto) === '') {
            return $this->resultado(self::MENSAJE_SOLO_TEXTO, 'no_texto', usuario: $usuario);
        }

        $texto = mb_substr(trim($texto), 0, self::LIMITE_MENSAJE);
        $conversacion = WhatsappConversacion::vigente((string) self::normalizarNumero($numeroWhatsApp), $usuario->id);

        return $conversacion->estado === WhatsappConversacion::INICIO
            ? $this->atender($usuario, $conversacion, $texto)
            : $this->continuarReporte($usuario, $conversacion, $texto);
    }

    // ------------------------------------------------------------------ Mensaje nuevo (estado «inicio»)

    private function atender(User $usuario, WhatsappConversacion $conversacion, string $texto): array
    {
        $r = $this->interprete->interpretar($texto);
        $intencion = $r['intencion'];

        $respuesta = match ($intencion) {
            'saludo' => $this->saludo($usuario),
            'ayuda' => $this->ayuda(),
            'consultar_dispositivo' => $this->consultarDispositivo($r['dispositivo'], $r['mencionado']),
            'consultar_incidencia' => $this->consultarIncidencia($usuario, $r['incidencia']),
            'mis_incidencias' => $this->misIncidencias($usuario),
            'reportar_incidencia' => $this->iniciarReporte($conversacion, $r),
            'confirmar', 'cancelar' => "No tengo ningún reporte en curso. Para reportar una falla escribe, por ejemplo: «la impresora DIS-0012 no imprime».",
            default => $this->noEntendido(),
        };

        if ($intencion === 'confirmar' || $intencion === 'cancelar') {
            $intencion = 'desconocida';
        }

        return $this->resultado($respuesta, $intencion, $r['interprete'], $usuario);
    }

    private function saludo(User $usuario): string
    {
        $nombre = strtok(trim($usuario->name), ' ');

        return "Hola, {$nombre} 👋 Soy el asistente virtual de SIGEDI del área de Cómputo/TI de la I.E. INA 54.\n\n".$this->ejemplos();
    }

    private function ayuda(): string
    {
        return "Puedo ayudarte con lo siguiente:\n\n".$this->ejemplos();
    }

    private function noEntendido(): string
    {
        return "No entendí tu mensaje 😅\n\n".$this->ejemplos();
    }

    private function ejemplos(): string
    {
        return "• Consultar un equipo: «estado de DIS-0012»\n"
            ."• Consultar una incidencia: «INC-2026-001»\n"
            ."• Ver tus incidencias abiertas: «mis incidencias»\n"
            ."• Reportar una falla: «la impresora DIS-0012 no imprime»\n\n"
            .'El código DIS-NNNN está en la etiqueta del equipo; si no lo tiene a la vista, pídelo al área de Cómputo.';
    }

    // ------------------------------------------------------------------ HU18: consultas

    private function consultarDispositivo(?Dispositivo $dispositivo, ?string $mencionado): string
    {
        if ($dispositivo) {
            $abiertas = $dispositivo->incidencias()->where('estado', '!=', 'cerrada')->count();
            $descripcion = $dispositivo->descripcionCorta();

            return "🖥️ *{$dispositivo->etiqueta()}*\n"
                .'Equipo: '.($descripcion !== '' ? $descripcion : '—')."\n"
                .'Ubicación: '.($dispositivo->ubicacion?->nombre ?? 'Sin ubicación')."\n"
                ."Estado: {$dispositivo->etiquetaEstado()}\n"
                .'Incidencias abiertas: '.$abiertas;
        }

        if ($mencionado) {
            return "No encontré ningún equipo con el código «{$mencionado}» en SIGEDI. "
                .'Revisa el código (por ejemplo, DIS-0012) e inténtalo de nuevo.';
        }

        return 'Indícame el código del equipo, por ejemplo: «estado de DIS-0012».';
    }

    private function consultarIncidencia(User $usuario, ?string $codigo): string
    {
        if (! $codigo) {
            return 'Indícame el número de la incidencia, por ejemplo: «INC-2026-001».';
        }

        $incidencia = Incidencia::with(['dispositivo', 'tecnico'])->where('codigo', $codigo)->first();

        if (! $incidencia) {
            return "No encontré la incidencia {$codigo} en SIGEDI. Revisa el número e inténtalo de nuevo.";
        }

        // Mismos permisos que la versión web (RNF01): el solicitante solo ve lo que él registró.
        if ($usuario->tieneRol(Role::USUARIO) && (int) $incidencia->solicitante_id !== (int) $usuario->id) {
            return 'Solo puedes consultar las incidencias que registraste.';
        }

        $texto = "🎫 *{$incidencia->codigo}*\n"
            ."Estado: {$incidencia->etiquetaEstado()}\n"
            ."Prioridad: {$incidencia->etiquetaPrioridad()}\n"
            .'Equipo: '.($incidencia->dispositivo?->etiqueta() ?? '—')."\n"
            .'Técnico: '.($incidencia->tecnico?->name ?? 'Sin asignar')."\n"
            .'Registrada: '.$incidencia->created_at?->format('d/m/Y H:i');

        if (in_array($incidencia->estado, ['resuelta', 'cerrada'], true) && filled($incidencia->solucion)) {
            $texto .= "\nSolución: ".mb_strimwidth((string) $incidencia->solucion, 0, 300, '…');
        }

        return $texto;
    }

    private function misIncidencias(User $usuario): string
    {
        $consulta = Incidencia::query()->with('dispositivo')->where('estado', '!=', 'cerrada');

        // El técnico ve las que tiene asignadas; los demás, las que ellos reportaron.
        $usuario->tieneRol(Role::TECNICO)
            ? $consulta->where('tecnico_id', $usuario->id)
            : $consulta->where('solicitante_id', $usuario->id);

        $total = (clone $consulta)->count();

        if ($total === 0) {
            return $usuario->tieneRol(Role::TECNICO)
                ? 'No tienes incidencias abiertas asignadas. 👍'
                : 'No tienes incidencias abiertas. 👍';
        }

        $incidencias = $consulta->ordenPrioridad()->limit(5)->get();
        $primera = $incidencias->first();
        $lineas = $incidencias->map(
            fn (Incidencia $i) => "• {$i->codigo} · {$i->etiquetaPrioridad()} · {$i->etiquetaEstado()}"
                .($i->dispositivo ? " · {$i->dispositivo->codigo}" : '')
        );

        $titulo = $usuario->tieneRol(Role::TECNICO) ? 'Incidencias abiertas asignadas a ti' : 'Tus incidencias abiertas';
        $texto = "📋 {$titulo} ({$total}):\n".$lineas->implode("\n");

        if ($total > 5) {
            $texto .= "\nY ".($total - 5).' más en el sistema web.';
        }

        return $texto."\n\nEscribe el código de una incidencia (por ejemplo, {$primera->codigo}) para ver su detalle.";
    }

    // ------------------------------------------------------------------ HU20: reporte con confirmación

    /** @param array<string,mixed> $r Resultado de Interprete::interpretar() */
    private function iniciarReporte(WhatsappConversacion $conversacion, array $r): string
    {
        $descripcion = $r['descripcion'];
        $datos = [
            'descripcion' => $descripcion,
            'categoria' => $r['categoria'] ?? 'Otro',
        ];

        /** @var Dispositivo|null $dispositivo */
        $dispositivo = $r['dispositivo'];

        if ($dispositivo?->estado === 'de_baja') {
            return "El equipo {$dispositivo->etiqueta()} está dado de baja y no admite reportes. "
                .'Si es otro equipo, escribe de nuevo el reporte con su código.';
        }

        if ($dispositivo) {
            $datos['dispositivo_id'] = $dispositivo->id;

            return $this->siguientePasoDelReporte($conversacion, $datos);
        }

        $conversacion->avanzar(WhatsappConversacion::ESPERAR_DISPOSITIVO, $datos);

        return $r['mencionado']
            ? $this->noEncontradoPidoCodigo($r['mencionado'])
            : "Con gusto te ayudo a reportarlo. ¿Cuál es el código del equipo? (por ejemplo, DIS-0012)\n"
                .'Si quieres anular el reporte, escribe CANCELAR.';
    }

    /** Estados siguientes: si ya hay equipo, pide la descripción o pasa a confirmar. */
    private function siguientePasoDelReporte(WhatsappConversacion $conversacion, array $datos): string
    {
        $datos = array_merge($conversacion->datos ?? [], $datos);

        if (mb_strlen((string) ($datos['descripcion'] ?? '')) < self::MINIMO_DESCRIPCION) {
            $conversacion->avanzar(WhatsappConversacion::ESPERAR_DESCRIPCION, $datos);

            return 'Cuéntame qué le pasa al equipo (mínimo 10 caracteres). Por ejemplo: «no enciende desde esta mañana».';
        }

        $conversacion->avanzar(WhatsappConversacion::CONFIRMAR_REPORTE, $datos);

        return $this->mensajeDeConfirmacion($datos);
    }

    private function mensajeDeConfirmacion(array $datos): string
    {
        $dispositivo = Dispositivo::with('ubicacion')->find($datos['dispositivo_id'] ?? 0);

        return "Voy a registrar este reporte:\n"
            .'🖥️ Equipo: '.($dispositivo?->etiqueta() ?? '—').($dispositivo ? ' ('.$dispositivo->descripcionCorta().')' : '')."\n"
            .'📍 Ubicación: '.($dispositivo?->ubicacion?->nombre ?? 'Sin ubicación')."\n"
            .'🏷️ Categoría: '.($datos['categoria'] ?? 'Otro')."\n"
            .'📝 Falla: '.($datos['descripcion'] ?? '')."\n\n"
            .'¿Lo registro? Responde *SÍ* para confirmar o *NO* para cancelar.';
    }

    private function noEncontradoPidoCodigo(string $mencionado): string
    {
        return "No encontré ningún equipo con el código «{$mencionado}». "
            ."Revisa el código (por ejemplo, DIS-0012) y envíalo de nuevo, o escribe CANCELAR.";
    }

    private function continuarReporte(User $usuario, WhatsappConversacion $conversacion, string $texto): array
    {
        $plano = Interprete::plano($texto);
        $estadoPrevio = $conversacion->estado;

        if (in_array($plano, Interprete::CANCELAR, true)) {
            $conversacion->reiniciar();

            return $this->resultado('Reporte cancelado. No se registró ninguna incidencia. Cuando quieras, vuelve a escribirme.', 'cancelar', usuario: $usuario);
        }

        $respuesta = match ($conversacion->estado) {
            WhatsappConversacion::ESPERAR_DISPOSITIVO => $this->recibirDispositivo($conversacion, $texto),
            WhatsappConversacion::ESPERAR_DESCRIPCION => $this->recibirDescripcion($conversacion, $texto),
            WhatsappConversacion::CONFIRMAR_REPORTE => $this->recibirConfirmacion($usuario, $conversacion, $plano),
            default => $this->noEntendido(),
        };

        // «confirmar» = el reporte quedó registrado; mientras tanto el mensaje sigue siendo parte de «reportar_incidencia».
        $intencion = $estadoPrevio === WhatsappConversacion::CONFIRMAR_REPORTE && $conversacion->estado === WhatsappConversacion::INICIO
            ? 'confirmar'
            : 'reportar_incidencia';

        return $this->resultado($respuesta, $intencion, 'reglas', $usuario);
    }

    private function recibirDispositivo(WhatsappConversacion $conversacion, string $texto): string
    {
        [$dispositivo, $mencionado] = $this->interprete->localizarDispositivo($texto);

        if ($dispositivo?->estado === 'de_baja') {
            return "El equipo {$dispositivo->etiqueta()} está dado de baja y no admite reportes. Envía el código de otro equipo o escribe CANCELAR.";
        }

        if ($dispositivo) {
            return $this->siguientePasoDelReporte($conversacion, ['dispositivo_id' => $dispositivo->id]);
        }

        return $mencionado
            ? $this->noEncontradoPidoCodigo($mencionado)
            : "Necesito el código del equipo con la falla (por ejemplo, DIS-0012). Si quieres anular el reporte, escribe CANCELAR.";
    }

    private function recibirDescripcion(WhatsappConversacion $conversacion, string $texto): string
    {
        $descripcion = Interprete::limpiarDescripcion($texto) ?? '';

        if (mb_strlen($descripcion) < self::MINIMO_DESCRIPCION) {
            return 'Cuéntame con un poco más de detalle qué le pasa al equipo (mínimo 10 caracteres), o escribe CANCELAR.';
        }

        return $this->siguientePasoDelReporte($conversacion, [
            'descripcion' => $descripcion,
            'categoria' => Interprete::reglas($texto)['categoria'],
        ]);
    }

    private function recibirConfirmacion(User $usuario, WhatsappConversacion $conversacion, string $plano): string
    {
        if (! in_array($plano, Interprete::CONFIRMAR, true)) {
            return "Responde *SÍ* para registrar el reporte o *NO* para cancelarlo.\n\n".$this->mensajeDeConfirmacion($conversacion->datos ?? []);
        }

        $datos = $conversacion->datos ?? [];
        $dispositivo = Dispositivo::find($datos['dispositivo_id'] ?? 0);

        if (! $dispositivo || $dispositivo->estado === 'de_baja') {
            $conversacion->reiniciar();

            return 'No pude registrar el reporte porque el equipo ya no está disponible. Vuelve a escribirme con el código de otro equipo.';
        }

        $incidencia = $this->comoUsuario($usuario, fn () => Incidencia::create([
            'codigo' => Incidencia::generarCodigo(),
            'dispositivo_id' => $dispositivo->id,
            'solicitante_id' => $usuario->id,
            'categoria' => in_array($datos['categoria'] ?? null, Incidencia::CATEGORIAS, true) ? $datos['categoria'] : 'Otro',
            'descripcion' => mb_substr((string) $datos['descripcion'], 0, 2000),
            'impacto' => 'medio',
            'urgencia' => 'media',
            'prioridad' => Incidencia::calcularPrioridad('medio', 'media'),
            'estado' => 'registrada',
            'canal' => 'whatsapp',
        ]));

        $conversacion->reiniciar();

        return "✅ Listo, registré tu incidencia.\n"
            ."Tu número de ticket es *{$incidencia->codigo}* (prioridad {$incidencia->etiquetaPrioridad()}).\n"
            ."Un técnico la revisará. Para ver su avance escribe «{$incidencia->codigo}».";
    }

    /**
     * Ejecuta una acción como el usuario que escribió por WhatsApp, para que la bitácora (HU13)
     * registre quién realizó la acción aunque el webhook no tenga sesión web.
     */
    private function comoUsuario(User $usuario, Closure $accion): mixed
    {
        $guardia = auth()->guard();
        $anterior = $guardia->user();
        $guardia->setUser($usuario);

        try {
            return $accion();
        } finally {
            $anterior ? $guardia->setUser($anterior) : $guardia->forgetUser();
        }
    }

    // ------------------------------------------------------------------ Utilidades

    /** @return array{respuesta:string, intencion:string, interprete:string, usuario:?User} */
    private function resultado(string $respuesta, string $intencion, string $interprete = 'reglas', ?User $usuario = null): array
    {
        return ['respuesta' => $respuesta, 'intencion' => $intencion, 'interprete' => $interprete, 'usuario' => $usuario];
    }

    /**
     * Compara números sin importar el formato: "+51 987 654 321", "987654321"
     * y "51987654321" se consideran el mismo número (últimos 9 dígitos).
     */
    public static function normalizarNumero(?string $numero): ?string
    {
        $digitos = preg_replace('/\D+/', '', (string) $numero);

        return strlen($digitos) >= 9 ? substr($digitos, -9) : null;
    }
}
