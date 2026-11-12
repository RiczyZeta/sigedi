<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * HU24 - Código interno del dispositivo (Sprint 5, semana 9).
 *
 * 1. Agrega el campo `codigo` (DIS-0001, DIS-0002, ...), único y obligatorio.
 * 2. Asigna el código a los dispositivos ya registrados, en el orden en que
 *    fueron registrados (id ascendente), sin modificar ningún otro dato.
 * 3. Vuelve opcional el `codigo_patrimonial` (conserva su índice único:
 *    si se registra, no puede repetirse; MySQL admite varios NULL).
 */
return new class extends Migration
{
    private const PREFIJO = 'DIS-';

    public function up(): void
    {
        Schema::table('dispositivos', function (Blueprint $table) {
            $table->string('codigo', 12)->nullable()->after('id');
        });

        // Asignación de códigos a los dispositivos existentes (p. ej., los 45 del área).
        $correlativo = 0;
        DB::table('dispositivos')->select('id')->orderBy('id')
            ->chunkById(200, function ($filas) use (&$correlativo) {
                foreach ($filas as $fila) {
                    $correlativo++;
                    DB::table('dispositivos')->where('id', $fila->id)->update([
                        'codigo' => self::PREFIJO.str_pad((string) $correlativo, 4, '0', STR_PAD_LEFT),
                    ]);
                }
            });

        // Los códigos patrimoniales vacíos ('') se guardan como NULL para no chocar con el índice único.
        DB::table('dispositivos')->where('codigo_patrimonial', '')->update(['codigo_patrimonial' => null]);

        $longitudPatrimonial = $this->longitudColumna('dispositivos', 'codigo_patrimonial') ?? 50;

        // Cada cambio en su propia operación: SQLite (pruebas) reconstruye la tabla en cada ALTER.
        Schema::table('dispositivos', function (Blueprint $table) {
            $table->string('codigo', 12)->nullable(false)->change();
        });
        Schema::table('dispositivos', function (Blueprint $table) {
            $table->unique('codigo');
        });
        Schema::table('dispositivos', function (Blueprint $table) use ($longitudPatrimonial) {
            $table->string('codigo_patrimonial', $longitudPatrimonial)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('dispositivos', function (Blueprint $table) {
            $table->dropUnique(['codigo']);
            $table->dropColumn('codigo');
        });
        // El código patrimonial se mantiene opcional: volverlo obligatorio fallaría
        // si ya existen dispositivos registrados sin él.
    }

    /** Lee la longitud actual de una columna VARCHAR para no alterarla al hacerla opcional. */
    private function longitudColumna(string $tabla, string $columna): ?int
    {
        foreach (Schema::getColumns($tabla) as $col) {
            if ($col['name'] === $columna && preg_match('/\((\d+)\)/', (string) $col['type'], $m)) {
                return (int) $m[1];
            }
        }

        return null;
    }
};
