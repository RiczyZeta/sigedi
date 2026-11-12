<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 5 (semana 10) - Puesta en marcha con WhatsApp real.
 *
 * Meta reenvía la misma notificación si no recibe el 200 a tiempo. Guardar el identificador del
 * mensaje (wa_message_id) con índice único garantiza que cada mensaje se atienda una sola vez,
 * aunque se limpie la caché o se reinicie el servidor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_mensajes', function (Blueprint $table) {
            $table->string('wa_message_id', 128)->nullable()->unique()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_mensajes', function (Blueprint $table) {
            $table->dropUnique(['wa_message_id']);
            $table->dropColumn('wa_message_id');
        });
    }
};
