<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** HU20 (Sprint 5, semana 10) - Estado del reporte de incidencia en curso por número de WhatsApp. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_conversaciones', function (Blueprint $table) {
            $table->id();
            $table->string('telefono', 20)->unique();                 // últimos 9 dígitos del número
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('estado', 30)->default('inicio');          // inicio | esperar_dispositivo | esperar_descripcion | confirmar_reporte
            $table->json('datos')->nullable();                        // dispositivo_id, descripcion, categoria
            $table->timestamp('expira_at')->nullable();               // 30 minutos sin respuesta
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_conversaciones');
    }
};
