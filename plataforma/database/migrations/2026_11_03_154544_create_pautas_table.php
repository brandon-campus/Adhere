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
        Schema::create('pautas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tratamiento_id')->constrained('tratamientos')->cascadeOnDelete();
            $table->json('horas')->comment('["08:00","20:00"]');
            $table->json('dias')->comment('ISO-8601: 1 = lunes ... 7 = domingo');
            $table->date('inicio');
            $table->date('fin')->nullable()->comment('Calculado a partir de la duración; null = indefinido');
            $table->unsignedSmallInteger('duracion_valor')->nullable();
            $table->string('duracion_unidad', 20)->nullable();
            $table->timestamp('reemplazada_at')->nullable()->comment('Las pautas no se editan: se reemplazan para conservar el histórico');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pautas');
    }
};
