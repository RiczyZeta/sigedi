<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** HU18 / HU20 (Sprint 5, semana 10) - Registro de los mensajes del asistente para el panel del administrador. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_mensajes', function (Blueprint $table) {
            $table->id();
            $table->string('telefono', 20);                           // enmascarado: ***321
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('texto')->nullable();                        // mensaje recibido (máx. 500 caracteres)
            $table->text('respuesta')->nullable();                    // respuesta enviada
            $table->string('intencion', 30)->nullable()->index();
            $table->string('interprete', 10)->nullable();             // reglas | gemini
            $table->string('estado_envio', 15)->default('enviado');   // enviado | error | simulado
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_mensajes');
    }
};
