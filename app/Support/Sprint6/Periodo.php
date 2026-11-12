<?php

namespace App\Support\Sprint6;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Throwable;

/** Periodo de análisis del panel de indicadores y de los reportes. */
final class Periodo
{
    public const OPCIONES = [
        'todo' => 'Todo',
        'mes' => 'Este mes',
        '30d' => 'Últimos 30 días',
        '90d' => 'Últimos 90 días',
        'anio' => 'Este año',
        'personalizado' => 'Personalizado',
    ];

    public function __construct(
        public readonly string $rango,
        public readonly ?Carbon $desde,
        public readonly ?Carbon $hasta,
    ) {
    }

    public static function desdeSolicitud(Request $request): self
    {
        $rango = (string) $request->query('rango', '');
        $desde = self::fecha($request->query('desde'));
        $hasta = self::fecha($request->query('hasta'));

        if ($rango === '' && ($desde || $hasta)) {
            $rango = 'personalizado';
        }

        $hoy = Carbon::now();

        return match ($rango) {
            'mes' => new self('mes', $hoy->copy()->startOfMonth(), $hoy->copy()->endOfDay()),
            '30d' => new self('30d', $hoy->copy()->subDays(29)->startOfDay(), $hoy->copy()->endOfDay()),
            '90d' => new self('90d', $hoy->copy()->subDays(89)->startOfDay(), $hoy->copy()->endOfDay()),
            'anio' => new self('anio', $hoy->copy()->startOfYear(), $hoy->copy()->endOfDay()),
            'personalizado' => self::personalizado($desde, $hasta),
            default => new self('todo', null, null),
        };
    }

    private static function personalizado(?Carbon $desde, ?Carbon $hasta): self
    {
        if ($desde && $hasta && $desde->greaterThan($hasta)) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        return new self('personalizado', $desde?->copy()->startOfDay(), $hasta?->copy()->endOfDay());
    }

    private static function fecha(mixed $valor): ?Carbon
    {
        if (! is_string($valor) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('Y-m-d', $valor)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    public function descripcion(): string
    {
        if (! $this->desde && ! $this->hasta) {
            return 'Todo el registro';
        }
        if ($this->desde && $this->hasta) {
            return 'Del '.$this->desde->format('d/m/Y').' al '.$this->hasta->format('d/m/Y');
        }

        return $this->desde ? 'Desde el '.$this->desde->format('d/m/Y') : 'Hasta el '.$this->hasta->format('d/m/Y');
    }

    /** @return array<string, string> Parámetros para reconstruir el periodo en un enlace. */
    public function parametros(): array
    {
        if ($this->rango !== 'personalizado') {
            return $this->rango === 'todo' ? [] : ['rango' => $this->rango];
        }

        return array_filter([
            'rango' => 'personalizado',
            'desde' => $this->desde?->format('Y-m-d'),
            'hasta' => $this->hasta?->format('Y-m-d'),
        ]);
    }
}
