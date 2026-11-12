<?php

use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Middleware\VerificarFirmaMeta;
use Illuminate\Support\Facades\Route;

/*
| Sprint 5 - Webhook de WhatsApp Cloud API (HU17).
| Se carga con el grupo "api": sin sesión ni CSRF, porque quien llama es Meta y no un usuario
| con navegador. Se limita a 120 solicitudes por minuto para evitar abusos.
*/
Route::middleware('throttle:120,1')->group(function () {
    Route::get('/webhook/whatsapp', [WhatsAppWebhookController::class, 'verificar'])
        ->name('whatsapp.verificar');

    Route::post('/webhook/whatsapp', [WhatsAppWebhookController::class, 'recibir'])
        ->middleware(VerificarFirmaMeta::class)
        ->name('whatsapp.recibir');
});
