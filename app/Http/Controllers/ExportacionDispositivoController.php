<?php

namespace App\Http\Controllers;

use App\Services\InventarioPdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Sprint 5/6 - HU08: exportación del inventario de dispositivos en PDF.
 * Acceso: solo administrador (lo controla RoleMiddleware en la ruta), igual que la importación desde Excel.
 */
class ExportacionDispositivoController extends Controller
{
    public function pdf(Request $request, InventarioPdf $inventario): Response
    {
        $datos = $inventario->datos($request->query(), $request->user());

        return response($inventario->generar($datos), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$inventario->nombreArchivo($datos['emitido']).'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
