<?php

namespace App\Support\Sprint6;

use DateTimeInterface;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Formatos en español (coma decimal, como en el informe de prácticas).
 */
final class Formato
{
    public static function numero(float|int|null $valor, int $decimales = 0): string
    {
        return number_format((float) $valor, $decimales, ',', ' ');
    }

    public static function porcentaje(float|int|null $valor, int $decimales = 1): string
    {
        if ($valor === null) {
            return '—';
        }

        return self::numero($valor, $decimales).' %';
    }

    /** Duración legible a partir de horas: 45 min · 18,5 h · 3,2 días. */
    public static function horas(?float $horas): string
    {
        if ($horas === null) {
            return '—';
        }
        if ($horas < 1) {
            return self::numero($horas * 60, 0).' min';
        }
        if ($horas < 48) {
            return self::numero($horas, 1).' h';
        }

        return self::numero($horas / 24, 1).' días';
    }

    /** Igual que horas(), pero agrega el total en horas cuando son días. */
    public static function horasDetalle(?float $horas): string
    {
        if ($horas === null || $horas < 48) {
            return self::horas($horas);
        }

        return self::horas($horas).' ('.self::numero($horas, 1).' h)';
    }

    public static function fecha(DateTimeInterface|string|null $fecha, string $formato = 'd/m/Y H:i'): string
    {
        if ($fecha === null || $fecha === '') {
            return '—';
        }
        try {
            return Carbon::parse($fecha)->format($formato);
        } catch (Throwable) {
            return (string) $fecha;
        }
    }

    /** Fecha de una actividad: sin hora cuando es 00:00 (pedido del Product Owner, Sprint 4). */
    public static function fechaActividad(DateTimeInterface|string|null $fecha): string
    {
        if ($fecha === null || $fecha === '') {
            return '—';
        }
        try {
            $c = Carbon::parse($fecha);

            return $c->format('H:i:s') === '00:00:00' ? $c->format('d/m/Y') : $c->format('d/m/Y H:i');
        } catch (Throwable) {
            return (string) $fecha;
        }
    }

    /** Muestra solo los últimos caracteres de un valor sensible. */
    public static function enmascarar(?string $valor, int $visibles = 4): string
    {
        $valor = (string) $valor;
        if ($valor === '') {
            return '—';
        }
        if (mb_strlen($valor) <= $visibles) {
            return str_repeat('•', mb_strlen($valor));
        }

        return '…'.mb_substr($valor, -$visibles);
    }
}
