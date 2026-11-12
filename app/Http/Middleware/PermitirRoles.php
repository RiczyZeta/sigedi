<?php

namespace App\Http\Middleware;

use App\Support\Sprint6\RolSigedi;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Control de acceso por rol de las rutas del Sprint 6 (error 403, como el
 * RoleMiddleware del Sprint 1). Uso: PermitirRoles::class.':administrador,tecnico'
 */
class PermitirRoles
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        if (! $usuario) {
            return redirect()->guest(Route::has('login') ? route('login') : url('/'));
        }

        // Usuario desactivado: se cierra la sesión (igual que EnsureUserIsActive)
        $atributos = method_exists($usuario, 'getAttributes') ? $usuario->getAttributes() : [];
        if (array_key_exists('activo', $atributos) && ! (bool) $atributos['activo']) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->guest(Route::has('login') ? route('login') : url('/'));
        }

        if ($roles !== [] && ! RolSigedi::tiene($usuario, ...$roles)) {
            abort(403, 'No tiene permiso para acceder a esta sección.');
        }

        return $next($request);
    }
}
