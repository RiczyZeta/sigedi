<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Páginas públicas (sin inicio de sesión) exigidas por Meta for Developers:
 * política de privacidad, instrucciones para eliminar datos del usuario
 * y términos de servicio.
 */
class PaginaLegalController extends Controller
{
    public function privacidad(): View
    {
        return view('legal.privacidad');
    }

    public function eliminacionDatos(): View
    {
        return view('legal.eliminacion-datos');
    }

    public function terminos(): View
    {
        return view('legal.terminos');
    }
}
