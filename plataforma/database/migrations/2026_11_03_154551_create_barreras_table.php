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
        // Catálogo de barreras agrupadas por las 5 dimensiones de la OMS.
        Schema::create('barreras', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('dimension_oms', 20)->index();
            $table->json('texto')->comment('Texto para el paciente (traducible)');
            $table->json('recomendacion')->nullable()->comment('Se muestra al paciente tras reportarla');
            $table->json('sugerencia_medico')->nullable()->comment('Sugerencia para el facultativo (reglas, sin LLM)');
            $table->boolean('en_vista_simple')->default(false)->comment('Máximo 6 en la vista simplificada');
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('barreras');
    }
};
