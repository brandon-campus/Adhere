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
        // Tomas materializadas a partir de las pautas (una fila por toma programada). registrada_por admite paciente o cuidador (Fase 2).
        Schema::create('tomas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tratamiento_id')->constrained('tratamientos')->cascadeOnDelete();
            $table->foreignId('pauta_id')->nullable()->constrained('pautas')->nullOnDelete();
            $table->dateTime('programada_para');
            $table->string('estado', 20)->default('pendiente');
            $table->dateTime('registrada_en')->nullable();
            $table->nullableMorphs('registrada_por');
            $table->string('origen', 20)->nullable();
            $table->timestamps();
            $table->unique(['tratamiento_id', 'programada_para']);
            $table->index(['estado', 'programada_para']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tomas');
    }
};
