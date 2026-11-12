<?php

namespace App\Console\Commands\Sprint6;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * RNF05 · Respaldo diario automático de la base de datos.
 *
 *     php artisan sigedi:respaldo
 *
 * Usa mysqldump (incluido en Laragon). Si no está disponible, genera el
 * respaldo con PHP. Conserva los últimos N archivos (SIGEDI_RESPALDO_CONSERVAR).
 * Se programa a diario desde Sprint6ServiceProvider (php artisan schedule:work).
 */
class RespaldoBaseDatos extends Command
{
    protected $signature = 'sigedi:respaldo {--conservar= : Cantidad de respaldos que se conservan}';

    protected $description = 'Respaldo de la base de datos de SIGEDI (RNF05) en storage/app/respaldos';

    public function handle(): int
    {
        $conexion = (string) config('database.default');
        $cfg = (array) config('database.connections.'.$conexion, []);
        $driver = (string) ($cfg['driver'] ?? '');

        $carpeta = (string) config('sigedi.respaldo.ruta', storage_path('app/respaldos'));
        File::ensureDirectoryExists($carpeta);
        $base = $carpeta.DIRECTORY_SEPARATOR.'sigedi_'.now()->format('Ymd_His');

        try {
            $archivo = match ($driver) {
                'mysql', 'mariadb' => $this->respaldoMysql($cfg, $base.'.sql'),
                'sqlite' => $this->respaldoSqlite($cfg, $base.'.sqlite'),
                default => throw new \RuntimeException('Motor de base de datos no soportado: '.$driver),
            };
        } catch (Throwable $e) {
            Log::error('SIGEDI: falló el respaldo de la base de datos', ['error' => $e->getMessage()]);
            $this->components->error('No se pudo generar el respaldo: '.$e->getMessage());

            return self::FAILURE;
        }

        $archivo = $this->comprimir($archivo);
        $eliminados = $this->rotar($carpeta);

        $tamano = number_format(filesize($archivo) / 1024, 1, ',', ' ').' KB';
        Log::info('SIGEDI: respaldo generado', ['archivo' => basename($archivo), 'tamano' => $tamano]);
        $this->components->info('Respaldo generado: '.$archivo.' ('.$tamano.')');
        if ($eliminados > 0) {
            $this->components->twoColumnDetail('Respaldos antiguos eliminados', (string) $eliminados);
        }

        return self::SUCCESS;
    }

    protected function respaldoMysql(array $cfg, string $archivo): string
    {
        $binario = (string) config('sigedi.respaldo.mysqldump', 'mysqldump');

        try {
            $resultado = Process::timeout(300)
                ->env(['MYSQL_PWD' => (string) ($cfg['password'] ?? '')])
                ->run([
                    $binario,
                    '--host='.($cfg['host'] ?? '127.0.0.1'),
                    '--port='.($cfg['port'] ?? '3306'),
                    '--user='.($cfg['username'] ?? 'root'),
                    '--single-transaction',
                    '--routines',
                    '--triggers',
                    '--default-character-set=utf8mb4',
                    '--result-file='.$archivo,
                    (string) ($cfg['database'] ?? ''),
                ]);

            if ($resultado->successful() && is_file($archivo) && filesize($archivo) > 0) {
                $this->components->twoColumnDetail('Método', 'mysqldump');

                return $archivo;
            }

            $this->components->warn('mysqldump no está disponible ('.trim($resultado->errorOutput() ?: 'sin detalle').'); se usará el respaldo con PHP.');
        } catch (Throwable $e) {
            $this->components->warn('mysqldump no está disponible; se usará el respaldo con PHP.');
        }

        return $this->respaldoPhp($archivo);
    }

    /** Respaldo con PHP: estructura y datos de cada tabla (bases de datos pequeñas, como SIGEDI). */
    protected function respaldoPhp(string $archivo): string
    {
        $pdo = DB::connection()->getPdo();
        $salida = fopen($archivo, 'wb');
        if ($salida === false) {
            throw new \RuntimeException('No se puede escribir en '.$archivo);
        }

        fwrite($salida, '-- Respaldo de SIGEDI generado el '.now()->format('d/m/Y H:i:s')."\n");
        fwrite($salida, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        foreach (DB::select('SHOW FULL TABLES') as $fila) {
            $valores = array_values((array) $fila);
            if (($valores[1] ?? 'BASE TABLE') !== 'BASE TABLE') {
                continue;
            }
            $tabla = (string) $valores[0];
            $crear = array_values((array) DB::selectOne('SHOW CREATE TABLE `'.$tabla.'`'))[1] ?? null;
            if (! $crear) {
                continue;
            }

            fwrite($salida, "DROP TABLE IF EXISTS `{$tabla}`;\n{$crear};\n");

            $lote = [];
            foreach (DB::table($tabla)->cursor() as $registro) {
                $lote[] = '('.implode(',', array_map(
                    fn ($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string) $v : $pdo->quote((string) $v)),
                    (array) $registro
                )).')';
                if (count($lote) >= 200) {
                    fwrite($salida, "INSERT INTO `{$tabla}` VALUES ".implode(",\n", $lote).";\n");
                    $lote = [];
                }
            }
            if ($lote !== []) {
                fwrite($salida, "INSERT INTO `{$tabla}` VALUES ".implode(",\n", $lote).";\n");
            }
            fwrite($salida, "\n");
        }

        fwrite($salida, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($salida);
        $this->components->twoColumnDetail('Método', 'PHP (PDO)');

        return $archivo;
    }

    protected function respaldoSqlite(array $cfg, string $archivo): string
    {
        $origen = (string) ($cfg['database'] ?? '');
        if ($origen === '' || $origen === ':memory:' || ! is_file($origen)) {
            throw new \RuntimeException('La base de datos SQLite no es un archivo.');
        }
        copy($origen, $archivo);

        return $archivo;
    }

    protected function comprimir(string $archivo): string
    {
        if (! function_exists('gzencode') || filesize($archivo) === 0) {
            return $archivo;
        }

        $comprimido = $archivo.'.gz';
        file_put_contents($comprimido, gzencode((string) file_get_contents($archivo), 6));
        @unlink($archivo);

        return $comprimido;
    }

    protected function rotar(string $carpeta): int
    {
        $conservar = max(1, (int) ($this->option('conservar') ?: config('sigedi.respaldo.conservar', 15)));
        $archivos = glob($carpeta.DIRECTORY_SEPARATOR.'sigedi_*') ?: [];
        usort($archivos, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        $eliminados = 0;
        foreach (array_slice($archivos, $conservar) as $viejo) {
            if (@unlink($viejo)) {
                $eliminados++;
            }
        }

        return $eliminados;
    }
}
