<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Barreras que el asistente detecta en lo que escribe el paciente. Sin la frase del paciente.
        Schema::create('barreras_detectadas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('mensaje_asistente_id')->nullable()->constrained('mensajes_asistente')->nullOnDelete();
            $table->foreignId('tratamiento_id')->nullable()->constrained('tratamientos')->nullOnDelete();
            $table->foreignId('barrera_id')->nullable()->comment('null = no coincide con el catálogo (revisar)')->constrained('barreras')->nullOnDelete();
            $table->string('dimension', 60);
            $table->string('subbarrera', 120);
            $table->text('recomendacion')->nullable()->comment('Recomendación para el profesional (asistente)');
            $table->string('estado', 20)->default('pendiente');
            $table->timestamps();

            $table->index(['paciente_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('barreras_detectadas');
    }
};
