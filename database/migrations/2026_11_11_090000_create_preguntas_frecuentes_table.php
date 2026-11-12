<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 6 · HU21: base de conocimiento administrada en el sistema.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preguntas_frecuentes', function (Blueprint $table) {
            $table->id();
            $table->string('pregunta', 200);
            $table->text('respuesta');
            $table->string('palabras_clave', 300)->nullable();
            $table->string('categoria', 40)->nullable()->index();
            $table->boolean('activo')->default(true)->index();
            $table->unsignedInteger('consultas')->default(0);
            $table->timestamp('ultima_consulta_at')->nullable();
            $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('actualizado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preguntas_frecuentes');
    }
};
