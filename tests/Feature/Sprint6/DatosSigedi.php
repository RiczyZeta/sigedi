<?php

namespace Tests\Feature\Sprint6;

use App\Models\User;
use App\Services\Sprint6\EsquemaSigedi;
use App\Support\Sprint6\Catalogo;
use App\Support\Sprint6\RolSigedi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use ReflectionClass;

/**
 * Datos de prueba del Sprint 6 creados directamente en las tablas de los
 * Sprints 1 a 5 (sin depender de factories). Los valores de estado,
 * prioridad y canal se toman de las constantes de los modelos del sistema
 * cuando existen, para que coincidan con los que usa la aplicación.
 */
trait DatosSigedi
{
    private int $secuencia = 0;

    protected function prepararSprint6(): void
    {
        EsquemaSigedi::olvidar();
        if (method_exists($this, 'withoutVite')) {
            $this->withoutVite();
        }
    }

    protected function usuario(string $rol, array $datos = []): User
    {
        $this->secuencia++;
        $id = DB::table('users')->insertGetId(array_merge([
            'role_id' => $this->rolId($rol),
            'name' => ucfirst($rol).' de prueba '.$this->secuencia,
            'email' => $rol.$this->secuencia.'.'.uniqid().'@sprint6.test',
            'whatsapp' => '9'.str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT),
            'activo' => true,
            'password' => Hash::make('secreto123'),
            'created_at' => now(),
            'updated_at' => now(),
        ], $datos));

        return User::query()->findOrFail($id);
    }

    protected function rolId(string $rol): int
    {
        $buscado = RolSigedi::normalizar($rol);
        foreach (DB::table('roles')->get(['id', 'nombre']) as $r) {
            if (RolSigedi::normalizar($r->nombre) === $buscado) {
                return (int) $r->id;
            }
        }

        return (int) DB::table('roles')->insertGetId([
            'nombre' => $buscado,
            'descripcion' => 'Rol '.$buscado.' (pruebas Sprint 6)',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function ubicacion(string $nombre = 'Taller de Computación'): int
    {
        $existente = DB::table('ubicaciones')->where('nombre', $nombre)->value('id');
        if ($existente) {
            return (int) $existente;
        }

        return (int) DB::table('ubicaciones')->insertGetId([
            'nombre' => $nombre,
            'descripcion' => 'Ambiente de prueba',
            'activo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function dispositivo(array $datos = []): int
    {
        $this->secuencia++;
        $fila = array_merge([
            'codigo_patrimonial' => null,
            'tipo' => 'Computadora',
            'marca' => 'Lenovo',
            'modelo' => 'ThinkCentre M70',
            'serie' => 'S6-'.$this->secuencia.'-'.uniqid(),
            'caracteristicas' => 'Core i5, 16 GB RAM',
            'estado' => $this->estadoDispositivo('operativo'),
            'ubicacion_id' => $this->ubicacion(),
            'responsable_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $datos);

        if (EsquemaSigedi::columna('dispositivos', 'codigo') && ! array_key_exists('codigo', $fila)) {
            $fila['codigo'] = 'DIS-'.str_pad((string) (9000 + $this->secuencia), 4, '0', STR_PAD_LEFT);
        }

        return (int) DB::table('dispositivos')->insertGetId($fila);
    }

    protected function incidencia(array $datos = []): int
    {
        $this->secuencia++;
        $fila = array_merge([
            'codigo' => 'INC-2026-'.str_pad((string) (900 + $this->secuencia), 3, '0', STR_PAD_LEFT),
            'dispositivo_id' => $datos['dispositivo_id'] ?? $this->dispositivo(),
            'solicitante_id' => $datos['solicitante_id'] ?? $this->usuario('usuario')->id,
            'tecnico_id' => null,
            'categoria' => 'Hardware',
            'descripcion' => 'Falla registrada en las pruebas del Sprint 6',
            'impacto' => $this->valorConstante(\App\Models\Incidencia::class, 'IMPACTO', ['medi'], 'medio'),
            'urgencia' => $this->valorConstante(\App\Models\Incidencia::class, 'URGENCIA', ['medi'], 'media'),
            'prioridad' => $this->prioridad('media'),
            'estado' => $this->estadoIncidencia('registrada'),
            'canal' => $this->canal('web'),
            'solucion' => null,
            'fecha_asignacion' => null,
            'fecha_cierre' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $datos);

        return (int) DB::table('incidencias')->insertGetId($fila);
    }

    /** Incidencia cerrada con una duración de atención exacta (en horas). */
    protected function incidenciaCerrada(float $horas, array $datos = []): int
    {
        $registro = Carbon::parse($datos['created_at'] ?? now()->subDays(2))->startOfHour();
        unset($datos['created_at']); // se usa la hora exacta para que la duración sea exacta

        return $this->incidencia(array_merge([
            'estado' => $this->estadoIncidencia('cerrada'),
            'created_at' => $registro,
            'fecha_asignacion' => $registro->copy()->addMinutes(30),
            'fecha_cierre' => $registro->copy()->addMinutes((int) round($horas * 60)),
            'solucion' => 'Se reemplazó el cable de energía.',
        ], $datos));
    }

    protected function estadoIncidencia(string $fase): string
    {
        $porDefecto = ['registrada' => 'registrada', 'asignada' => 'asignada', 'en_atencion' => 'en_atencion', 'resuelta' => 'resuelta', 'cerrada' => 'cerrada'][$fase];

        return $this->valorConstante(\App\Models\Incidencia::class, 'ESTADO', [], $porDefecto, fn ($v) => Catalogo::faseIncidencia($v) === $fase);
    }

    protected function estadoDispositivo(string $fase): string
    {
        $porDefecto = ['operativo' => 'operativo', 'mantenimiento' => 'en_mantenimiento', 'inoperativo' => 'inoperativo', 'baja' => 'de_baja'][$fase];

        return $this->valorConstante(\App\Models\Dispositivo::class, 'ESTADO', [], $porDefecto, fn ($v) => Catalogo::faseDispositivo($v) === $fase);
    }

    protected function prioridad(string $nivel): string
    {
        return $this->valorConstante(\App\Models\Incidencia::class, 'PRIORIDAD', [], $nivel, fn ($v) => Catalogo::nivelPrioridad($v) === $nivel);
    }

    protected function canal(string $canal): string
    {
        $esWhatsApp = $canal === 'whatsapp';

        return $this->valorConstante(\App\Models\Incidencia::class, 'CANAL', [], $canal, fn ($v) => Catalogo::esWhatsApp($v) === $esWhatsApp && Catalogo::clave($v) !== '');
    }

    /**
     * Busca en las constantes del modelo un valor que cumpla la condición:
     * primero las constantes de texto cuyo nombre empieza con el prefijo
     * (ESTADO_EN_ATENCION) y luego los arreglos (ESTADOS = ['en_atencion' => ...]).
     */
    protected function valorConstante(string $clase, string $prefijo, array $palabras, string $porDefecto, ?callable $condicion = null): string
    {
        if (! class_exists($clase)) {
            return $porDefecto;
        }

        $condicion ??= function ($v) use ($palabras) {
            foreach ($palabras as $p) {
                if (str_contains(Catalogo::clave($v), $p)) {
                    return true;
                }
            }

            return false;
        };

        $constantes = (new ReflectionClass($clase))->getConstants();
        foreach ($constantes as $nombre => $valor) {
            if (is_string($valor) && str_starts_with($nombre, $prefijo) && strlen($valor) <= 20 && $condicion($valor)) {
                return $valor;
            }
        }
        foreach ($constantes as $nombre => $valor) {
            if (! is_array($valor) || ! str_starts_with($nombre, $prefijo)) {
                continue;
            }
            foreach ($valor as $k => $v) {
                if (is_string($k) && strlen($k) <= 20 && $condicion($k)) {
                    return $k;
                }
                if (is_string($v) && strlen($v) <= 20 && $condicion($v)) {
                    return $v;
                }
            }
        }

        return $porDefecto;
    }
}
