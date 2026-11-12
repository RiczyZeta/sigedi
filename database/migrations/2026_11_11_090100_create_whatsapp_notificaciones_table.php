<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 6 · HU22: registro de los avisos por WhatsApp de cambio de estado.
 * Guarda el resultado de cada envío (enviada, pendiente, fallida u omitida)
 * y el código de error de Meta, por ejemplo 131031 (cuenta bloqueada).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_notificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incidencia_id')->nullable()->constrained('incidencias')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo', 30)->default('cambio_estado');
            $table->string('estado_anterior', 30)->nullable();
            $table->string('estado_nuevo', 30)->nullable();
            $table->text('mensaje');
            $table->string('estado_envio', 15)->default('pendiente')->index();
            $table->unsignedTinyInteger('intentos')->default(0);
            $table->string('codigo_error', 20)->nullable();
            $table->string('detalle_error', 500)->nullable();
            $table->string('wa_message_id', 150)->nullable();
            $table->timestamp('enviada_at')->nullable();
            $table->timestamp('ultimo_intento_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'estado_envio']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_notificaciones');
    }
};
