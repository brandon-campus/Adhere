<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tomas extra: el paciente registra otra toma de un momento que ya tenía registrado (p. ej. analgésicos).
     * Se guardan aparte de las programadas y no cuentan para la adherencia ni para el semáforo.
     */
    public function up(): void
    {
        Schema::table('tomas', function (Blueprint $table) {
            $table->boolean('extra')->default(false)->after('a_demanda')->comment('Toma adicional a la programada: no cuenta para la adherencia');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tomas', function (Blueprint $table) {
            $table->dropColumn('extra');
        });
    }
};
