<?php

namespace App\Support\Sprint6;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use WeakMap;

/**
 * Resuelve el rol de un usuario de SIGEDI (administrador, técnico o usuario)
 * a partir de users.role_id → roles.nombre, sin depender de los métodos del
 * modelo User. Acepta «Administrador», «administrador», «Técnico», «tecnico»...
 */
final class RolSigedi
{
    public const ADMINISTRADOR = 'administrador';
    public const TECNICO = 'tecnico';
    public const USUARIO = 'usuario';

    private static ?WeakMap $cache = null;

    public static function de(?Authenticatable $usuario): ?string
    {
        if ($usuario === null) {
            return null;
        }

        self::$cache ??= new WeakMap();
        if (isset(self::$cache[$usuario])) {
            return self::$cache[$usuario];
        }

        if ($usuario instanceof Model) {
            $atributos = $usuario->getAttributes();
            $roleId = $atributos['role_id'] ?? $atributos['rol_id'] ?? null;
        } else {
            $roleId = $usuario->role_id ?? null;
        }

        $nombre = $roleId !== null
            ? DB::table('roles')->where('id', $roleId)->value('nombre')
            : null;

        return self::$cache[$usuario] = self::normalizar(is_string($nombre) ? $nombre : null);
    }

    public static function normalizar(?string $nombre): string
    {
        $k = Catalogo::clave($nombre);

        if (str_contains($k, 'admin')) {
            return self::ADMINISTRADOR;
        }
        if (str_contains($k, 'tecn') || str_contains($k, 'soporte')) {
            return self::TECNICO;
        }

        return self::USUARIO;
    }

    public static function tiene(?Authenticatable $usuario, string ...$roles): bool
    {
        $rol = self::de($usuario);
        if ($rol === null) {
            return false;
        }

        $permitidos = array_map(fn (string $r) => self::normalizar($r), $roles);

        return in_array($rol, $permitidos, true);
    }

    public static function esAdministrador(?Authenticatable $usuario): bool
    {
        return self::de($usuario) === self::ADMINISTRADOR;
    }

    public static function esTecnico(?Authenticatable $usuario): bool
    {
        return self::de($usuario) === self::TECNICO;
    }

    public static function etiqueta(?string $rol): string
    {
        return match ($rol) {
            self::ADMINISTRADOR => 'Administrador',
            self::TECNICO => 'Técnico',
            self::USUARIO => 'Usuario',
            default => 'Sin rol',
        };
    }
}
