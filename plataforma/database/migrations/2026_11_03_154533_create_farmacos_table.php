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
        Schema::create('farmacos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_comercial');
            $table->string('principio_activo');
            $table->string('concentracion', 60)->nullable();
            $table->json('unidades')->comment('Unidades disponibles: comprimido, capsula, ml...');
            $table->json('para_que_sirve')->nullable();
            $table->json('si_no_lo_tomo')->nullable();
            $table->json('como_se_administra')->nullable();
            $table->json('efectos_secundarios')->nullable();
            $table->json('otras_formas')->nullable();
            $table->json('dosis_olvidada')->nullable();
            $table->text('fuente')->nullable()->comment('Fuente verificada: texto o URL');
            $table->date('revisado_at')->nullable();
            $table->boolean('pendiente_revision')->default(false)->comment('Alta desde "No encuentro mi medicamento"');
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->index('nombre_comercial');
            $table->index('principio_activo');
        });

        Schema::create('farmaco_enfermedad', function (Blueprint $table) {
            $table->foreignId('farmaco_id')->constrained('farmacos')->cascadeOnDelete();
            $table->foreignId('enfermedad_id')->constrained('enfermedades')->cascadeOnDelete();
            $table->primary(['farmaco_id', 'enfermedad_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('farmaco_enfermedad');
        Schema::dropIfExists('farmacos');
    }
};
