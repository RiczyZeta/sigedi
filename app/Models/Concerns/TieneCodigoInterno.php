<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * HU24 - Código interno del dispositivo.
 *
 * - El código (DIS-0001, DIS-0002, ...) se asigna automáticamente al crear el
 *   registro (formulario, importación desde Excel o cualquier otro origen).
 * - Es correlativo, no se edita y no se reutiliza (los equipos de baja lo conservan).
 * - El código patrimonial pasa a ser un dato opcional.
 *
 * Uso: en App\Models\Dispositivo agregar `use TieneCodigoInterno;`
 */
trait TieneCodigoInterno
{
    public static string $prefijoCodigo = 'DIS-';

    /** Laravel ejecuta este método automáticamente al iniciar el modelo. */
    public static function bootTieneCodigoInterno(): void
    {
        static::creating(function ($dispositivo) {
            // Siempre lo asigna el sistema; se ignora cualquier valor enviado.
            $dispositivo->codigo = static::siguienteCodigo();
        });

        static::updating(function ($dispositivo) {
            // El código es inmutable: si alguien intenta cambiarlo, se conserva el original.
            if ($dispositivo->isDirty('codigo')) {
                $dispositivo->codigo = $dispositivo->getOriginal('codigo');
            }
        });
    }

    /**
     * Registra un dispositivo dentro de una transacción, para que el bloqueo del
     * cálculo del correlativo evite códigos repetidos si dos usuarios registran a la vez.
     */
    public static function registrar(array $atributos): static
    {
        return DB::transaction(fn () => static::create($atributos));
    }

    /** Calcula el siguiente código a partir del mayor código existente. */
    public static function siguienteCodigo(): string
    {
        $ultimo = static::query()->withoutGlobalScopes()   // incluye registros eliminados lógicamente
            ->whereNotNull('codigo')
            ->lockForUpdate()
            ->orderByRaw('LENGTH(codigo) DESC')            // DIS-10000 es mayor que DIS-9999
            ->orderByDesc('codigo')
            ->value('codigo');

        $numero = $ultimo ? (int) substr($ultimo, strlen(static::$prefijoCodigo)) : 0;

        return static::formatearCodigo($numero + 1);
    }

    public static function formatearCodigo(int $numero): string
    {
        return static::$prefijoCodigo.str_pad((string) $numero, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Convierte lo que escribe un usuario ("dis 12", "DIS12", "dis-0012") al
     * formato oficial (DIS-0012). Devuelve null si el texto no es un código interno.
     * Lo usarán la búsqueda web y el asistente de WhatsApp (HU18).
     */
    public static function normalizarCodigoInterno(?string $texto): ?string
    {
        $prefijo = rtrim(static::$prefijoCodigo, '-');

        if ($texto !== null && preg_match('/\b'.$prefijo.'[\s\-_]*0*(\d{1,6})\b/i', $texto, $m)) {
            return static::formatearCodigo((int) $m[1]);
        }

        return null;
    }

    /** Código patrimonial opcional: vacío => null. */
    public static function normalizarCodigoPatrimonial(?string $valor): ?string
    {
        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;
    }

    /** Número de serie opcional: vacío o marcadores como "S/N", "N/A", "-" => null. */
    public static function normalizarSerie(?string $valor): ?string
    {
        $valor = trim((string) $valor);
        $sinSerie = ['', '-', '--', 'S/N', 'SN', 'S.N.', 'N/A', 'NA', 'SIN SERIE', 'NINGUNO'];

        return in_array(mb_strtoupper($valor), $sinSerie, true) ? null : $valor;
    }

    /** Búsqueda parcial por código interno o código patrimonial (HU07). */
    public function scopeBuscarCodigo(Builder $query, ?string $termino): Builder
    {
        $termino = trim((string) $termino);

        if ($termino === '') {
            return $query;
        }

        $normalizado = static::normalizarCodigoInterno($termino);

        return $query->where(function (Builder $q) use ($termino, $normalizado) {
            $q->where('codigo', 'like', "%{$termino}%")
                ->orWhere('codigo_patrimonial', 'like', "%{$termino}%");

            if ($normalizado) {
                $q->orWhere('codigo', $normalizado);
            }
        });
    }
}
