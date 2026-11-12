<?php

namespace App\Services\Sprint6;

use Illuminate\Support\Facades\Schema;

/**
 * Consulta, con caché por proceso, qué tablas y columnas existen en la base
 * de datos de SIGEDI. Permite que el Sprint 6 se adapte a la estructura real
 * (por ejemplo, dispositivos.codigo del Sprint 5 o bitacoras.fecha del Sprint 4).
 */
final class EsquemaSigedi
{
    /** @var array<string, list<string>> */
    private static array $columnas = [];

    /** @var array<string, bool> */
    private static array $tablas = [];

    public static function tabla(string $tabla): bool
    {
        return self::$tablas[$tabla] ??= Schema::hasTable($tabla);
    }

    public static function columna(string $tabla, string $columna): bool
    {
        if (! self::tabla($tabla)) {
            return false;
        }

        self::$columnas[$tabla] ??= array_map('strtolower', Schema::getColumnListing($tabla));

        return in_array(strtolower($columna), self::$columnas[$tabla], true);
    }

    /** Columna que identifica al dispositivo: codigo (DIS-NNNN) o, si no existe, codigo_patrimonial. */
    public static function codigoDispositivo(string $alias = 'd'): string
    {
        return $alias.'.'.(self::columna('dispositivos', 'codigo') ? 'codigo' : 'codigo_patrimonial');
    }

    public static function fechaBitacora(string $alias = 'b'): string
    {
        return $alias.'.'.(self::columna('bitacoras', 'fecha') ? 'fecha' : 'created_at');
    }

    public static function olvidar(): void
    {
        self::$columnas = [];
        self::$tablas = [];
    }
}
