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
        // Guías oficiales (PDF) para el asistente.
        Schema::create('guias', function (Blueprint $table) {
            $table->id();
            $table->string('titulo');
            $table->string('archivo');
            $table->string('idioma', 5)->default('es');
            $table->boolean('activa')->default(true);
            $table->timestamp('indexada_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guias');
    }
};
