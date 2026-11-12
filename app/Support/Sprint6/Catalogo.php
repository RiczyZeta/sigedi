<?php

namespace App\Support\Sprint6;

/**
 * Etiquetas, orden y colores de los estados de SIGEDI.
 *
 * No depende del texto exacto guardado en la base de datos: clasifica cada
 * valor por palabras clave (registr, asign, atenc, resuelt, cerrad...). Así
 * funciona igual con «en_atencion», «En atención» o «EN ATENCION».
 */
final class Catalogo
{
    /** Paleta de estado (bueno / advertencia / crítico / neutro). */
    public const COLOR_BUENO = '#0ca30c';
    public const COLOR_ADVERTENCIA = '#fab219';
    public const COLOR_CRITICO = '#d03b3b';
    public const COLOR_NEUTRO = '#898781';

    /** Color único para gráficos de una sola serie (verde institucional). */
    public const COLOR_SERIE = '#1d7a46';

    /** Series del gráfico de tendencia (validadas para daltonismo). */
    public const COLOR_REGISTRADAS = '#2a78d6';
    public const COLOR_CERRADAS = '#eb6834';

    public const FASES_INCIDENCIA = [
        'registrada' => ['etiqueta' => 'Registrada', 'orden' => 1, 'badge' => 'text-bg-secondary', 'hex' => '#6c757d', 'texto' => '#ffffff'],
        'asignada' => ['etiqueta' => 'Asignada', 'orden' => 2, 'badge' => 'text-bg-info', 'hex' => '#0dcaf0', 'texto' => '#0b0b0b'],
        'en_atencion' => ['etiqueta' => 'En atención', 'orden' => 3, 'badge' => 'text-bg-primary', 'hex' => '#0d6efd', 'texto' => '#ffffff'],
        'resuelta' => ['etiqueta' => 'Resuelta', 'orden' => 4, 'badge' => 'text-bg-success', 'hex' => '#198754', 'texto' => '#ffffff'],
        'cerrada' => ['etiqueta' => 'Cerrada', 'orden' => 5, 'badge' => 'text-bg-dark', 'hex' => '#212529', 'texto' => '#ffffff'],
    ];

    public const FASES_DISPOSITIVO = [
        'operativo' => ['etiqueta' => 'Operativo', 'orden' => 1, 'color' => self::COLOR_BUENO, 'texto' => '#ffffff', 'icono' => 'bi-check-circle-fill', 'badge' => 'text-bg-success'],
        'mantenimiento' => ['etiqueta' => 'En mantenimiento', 'orden' => 2, 'color' => self::COLOR_ADVERTENCIA, 'texto' => '#0b0b0b', 'icono' => 'bi-tools', 'badge' => 'text-bg-warning'],
        'inoperativo' => ['etiqueta' => 'Inoperativo', 'orden' => 3, 'color' => self::COLOR_CRITICO, 'texto' => '#ffffff', 'icono' => 'bi-x-octagon-fill', 'badge' => 'text-bg-danger'],
        'baja' => ['etiqueta' => 'De baja', 'orden' => 4, 'color' => self::COLOR_NEUTRO, 'texto' => '#ffffff', 'icono' => 'bi-archive-fill', 'badge' => 'text-bg-secondary'],
    ];

    public const NIVELES_PRIORIDAD = [
        'critica' => ['etiqueta' => 'Crítica', 'orden' => 1, 'badge' => 'text-bg-danger', 'hex' => '#d03b3b', 'texto' => '#ffffff'],
        'alta' => ['etiqueta' => 'Alta', 'orden' => 2, 'badge' => 'text-bg-warning', 'hex' => '#fab219', 'texto' => '#0b0b0b'],
        'media' => ['etiqueta' => 'Media', 'orden' => 3, 'badge' => 'text-bg-primary', 'hex' => '#2a78d6', 'texto' => '#ffffff'],
        'baja' => ['etiqueta' => 'Baja', 'orden' => 4, 'badge' => 'text-bg-success', 'hex' => '#1d7a46', 'texto' => '#ffffff'],
    ];

    /** Texto en minúsculas, sin tildes ni signos, con espacios simples. */
    public static function clave(?string $valor): string
    {
        $v = mb_strtolower(trim((string) $valor), 'UTF-8');
        $v = strtr($v, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
            'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u', 'ç' => 'c',
        ]);
        $v = preg_replace('/[^a-z0-9]+/', ' ', $v) ?? '';

        return trim(preg_replace('/\s+/', ' ', $v) ?? '');
    }

    public static function humanizar(?string $valor): string
    {
        $t = trim(str_replace(['_', '-'], ' ', (string) $valor));
        if ($t === '') {
            return 'Sin dato';
        }

        return mb_strtoupper(mb_substr($t, 0, 1, 'UTF-8'), 'UTF-8').mb_substr($t, 1, null, 'UTF-8');
    }

    // ------------------------------------------------------------------
    // Incidencias
    // ------------------------------------------------------------------

    public static function faseIncidencia(?string $estado): string
    {
        $k = self::clave($estado);

        return match (true) {
            $k === '' => 'otro',
            str_contains($k, 'cerrad') => 'cerrada',
            str_contains($k, 'resuelt') || str_contains($k, 'solucionad') => 'resuelta',
            str_contains($k, 'atenc') || str_contains($k, 'proceso') || str_contains($k, 'curso') => 'en_atencion',
            str_contains($k, 'asign') => 'asignada',
            str_contains($k, 'registr') || str_contains($k, 'nueva') || str_contains($k, 'abiert') || str_contains($k, 'pendiente') => 'registrada',
            default => 'otro',
        };
    }

    public static function etiquetaEstadoIncidencia(?string $estado): string
    {
        return self::FASES_INCIDENCIA[self::faseIncidencia($estado)]['etiqueta'] ?? self::humanizar($estado);
    }

    public static function badgeEstadoIncidencia(?string $estado): string
    {
        return self::FASES_INCIDENCIA[self::faseIncidencia($estado)]['badge'] ?? 'text-bg-light';
    }

    public static function hexEstadoIncidencia(?string $estado): array
    {
        $f = self::FASES_INCIDENCIA[self::faseIncidencia($estado)] ?? ['hex' => '#adb5bd', 'texto' => '#0b0b0b'];

        return [$f['hex'], $f['texto']];
    }

    /** Abierta = todavía no resuelta (registrada, asignada o en atención). */
    public static function incidenciaAbierta(?string $estado): bool
    {
        return in_array(self::faseIncidencia($estado), ['registrada', 'asignada', 'en_atencion', 'otro'], true);
    }

    // ------------------------------------------------------------------
    // Dispositivos
    // ------------------------------------------------------------------

    public static function faseDispositivo(?string $estado): string
    {
        $k = self::clave($estado);

        return match (true) {
            $k === '' => 'otro',
            str_contains($k, 'inoperativ') || str_contains($k, 'inactiv') || str_contains($k, 'malogr') || str_contains($k, 'averiad') => 'inoperativo',
            str_contains($k, 'baja') => 'baja',
            str_contains($k, 'manten') || str_contains($k, 'repar') => 'mantenimiento',
            str_contains($k, 'operativ') || str_contains($k, 'activo') || str_contains($k, 'bueno') => 'operativo',
            default => 'otro',
        };
    }

    public static function etiquetaEstadoDispositivo(?string $estado): string
    {
        return self::FASES_DISPOSITIVO[self::faseDispositivo($estado)]['etiqueta'] ?? self::humanizar($estado);
    }

    public static function badgeEstadoDispositivo(?string $estado): string
    {
        return self::FASES_DISPOSITIVO[self::faseDispositivo($estado)]['badge'] ?? 'text-bg-light';
    }

    public static function hexEstadoDispositivo(?string $estado): array
    {
        $f = self::FASES_DISPOSITIVO[self::faseDispositivo($estado)] ?? ['color' => '#adb5bd', 'texto' => '#0b0b0b'];

        return [$f['color'], $f['texto']];
    }

    // ------------------------------------------------------------------
    // Prioridad
    // ------------------------------------------------------------------

    public static function nivelPrioridad(?string $prioridad): string
    {
        $k = self::clave($prioridad);

        return match (true) {
            str_contains($k, 'critic') || str_contains($k, 'urgent') => 'critica',
            str_contains($k, 'alta') || $k === 'alto' => 'alta',
            str_contains($k, 'media') || $k === 'medio' => 'media',
            str_contains($k, 'baja') || $k === 'bajo' => 'baja',
            default => 'otro',
        };
    }

    public static function etiquetaPrioridad(?string $prioridad): string
    {
        return self::NIVELES_PRIORIDAD[self::nivelPrioridad($prioridad)]['etiqueta'] ?? self::humanizar($prioridad);
    }

    public static function badgePrioridad(?string $prioridad): string
    {
        return self::NIVELES_PRIORIDAD[self::nivelPrioridad($prioridad)]['badge'] ?? 'text-bg-light';
    }

    public static function hexPrioridad(?string $prioridad): array
    {
        $p = self::NIVELES_PRIORIDAD[self::nivelPrioridad($prioridad)] ?? ['hex' => '#adb5bd', 'texto' => '#0b0b0b'];

        return [$p['hex'], $p['texto']];
    }

    // ------------------------------------------------------------------
    // Canal de registro
    // ------------------------------------------------------------------

    public static function esWhatsApp(?string $canal): bool
    {
        $k = self::clave($canal);

        return str_contains($k, 'whats') || $k === 'wa';
    }

    public static function etiquetaCanal(?string $canal): string
    {
        $k = self::clave($canal);
        if ($k === '') {
            return 'Sin dato';
        }
        if (self::esWhatsApp($canal)) {
            return 'WhatsApp';
        }
        if (str_contains($k, 'web') || str_contains($k, 'sistema')) {
            return 'Web';
        }

        return self::humanizar($canal);
    }
}
