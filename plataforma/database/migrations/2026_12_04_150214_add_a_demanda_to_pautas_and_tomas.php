<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Medicamentos "a demanda" (sin pauta fija, p. ej. inhaladores): no generan tomas programadas ni alarmas,
     * y sus tomas registradas no cuentan para la adherencia ni para el semáforo.
     */
    public function up(): void
    {
        Schema::table('pautas', function (Blueprint $table) {
            $table->boolean('a_demanda')->default(false)->after('horas_por_confirmar')->comment('Sin pauta fija: no genera tomas programadas');
        });

        Schema::table('tomas', function (Blueprint $table) {
            $table->boolean('a_demanda')->default(false)->after('cantidad')->comment('Registrada por el paciente sin programar: no cuenta para la adherencia');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tomas', function (Blueprint $table) {
            $table->dropColumn('a_demanda');
        });

        Schema::table('pautas', function (Blueprint $table) {
            $table->dropColumn('a_demanda');
        });
    }
};
