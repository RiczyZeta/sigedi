<?php

use App\Http\Controllers\Sprint6\CanalWhatsAppController;
use App\Http\Controllers\Sprint6\PanelIndicadoresController;
use App\Http\Controllers\Sprint6\PreguntaFrecuenteController;
use App\Http\Controllers\Sprint6\ReporteController;
use App\Http\Middleware\PermitirRoles;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SIGEDI · Rutas del Sprint 6
|--------------------------------------------------------------------------
| Se cargan desde App\Providers\Sprint6ServiceProvider dentro del grupo «web»
| (sesión y CSRF), así que no es necesario modificar routes/web.php.
|
| Permisos (error 403 si no corresponde):
|   - Todos los roles ............ /ayuda
|   - Administrador y técnico .... indicadores, reportes y preguntas frecuentes
|   - Solo administrador ......... canal WhatsApp (diagnóstico, avisos, simulador)
*/

$base = ['auth'];
if (class_exists(\App\Http\Middleware\EnsureUserIsActive::class)) {
    $base[] = \App\Http\Middleware\EnsureUserIsActive::class;
}

$adminTecnico = array_merge($base, [PermitirRoles::class.':administrador,tecnico']);
$soloAdministrador = array_merge($base, [PermitirRoles::class.':administrador']);

Route::middleware(array_merge($base, [PermitirRoles::class]))->group(function () {
    Route::get('/ayuda', [PreguntaFrecuenteController::class, 'ayuda'])->name('ayuda');
});

Route::middleware($adminTecnico)->group(function () {
    // HU23 · Panel de indicadores
    Route::get('/indicadores', [PanelIndicadoresController::class, 'index'])->name('indicadores.index');
    Route::get('/indicadores/pdf', [PanelIndicadoresController::class, 'pdf'])->name('indicadores.pdf');

    // HU08 · Reportes PDF y Excel
    Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes.index');
    Route::get('/reportes/inventario/pdf', [ReporteController::class, 'inventarioPdf'])->name('reportes.inventario.pdf');
    Route::get('/reportes/inventario/excel', [ReporteController::class, 'inventarioExcel'])->name('reportes.inventario.excel');
    Route::get('/reportes/incidencias/pdf', [ReporteController::class, 'incidenciasPdf'])->name('reportes.incidencias.pdf');
    Route::get('/reportes/incidencias/excel', [ReporteController::class, 'incidenciasExcel'])->name('reportes.incidencias.excel');
    Route::get('/reportes/dispositivos/{dispositivo}/ficha', [ReporteController::class, 'fichaPdf'])
        ->whereNumber('dispositivo')
        ->name('reportes.ficha.pdf');

    // HU21 · Base de conocimiento del asistente
    Route::post('/preguntas-frecuentes/probar', [PreguntaFrecuenteController::class, 'probar'])->name('faq.probar');
    Route::patch('/preguntas-frecuentes/{pregunta}/estado', [PreguntaFrecuenteController::class, 'cambiarEstado'])
        ->whereNumber('pregunta')
        ->name('faq.estado');
    Route::resource('preguntas-frecuentes', PreguntaFrecuenteController::class)
        ->except(['show'])
        ->parameters(['preguntas-frecuentes' => 'pregunta'])
        ->names('faq');
});

Route::middleware($soloAdministrador)->group(function () {
    // Integración final web–WhatsApp
    Route::get('/whatsapp/canal', [CanalWhatsAppController::class, 'index'])->name('whatsapp.canal');
    Route::post('/whatsapp/canal/diagnostico', [CanalWhatsAppController::class, 'diagnostico'])->name('whatsapp.diagnostico');
    Route::post('/whatsapp/canal/simular', [CanalWhatsAppController::class, 'simular'])->name('whatsapp.simular');
    Route::post('/whatsapp/notificaciones/reintentar', [CanalWhatsAppController::class, 'reintentarTodas'])->name('whatsapp.reintentar.todas');
    Route::post('/whatsapp/notificaciones/{notificacion}/reintentar', [CanalWhatsAppController::class, 'reintentar'])
        ->whereNumber('notificacion')
        ->name('whatsapp.reintentar');
});
