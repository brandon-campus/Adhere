<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El profesional puede editar el tratamiento de un paciente ya registrado (27/11).
     */
    public function up(): void
    {
        Schema::table('pautas', function (Blueprint $table) {
            $table->boolean('horas_por_confirmar')->default(false)->after('momentos')->comment('El profesional añadió o cambió la pauta: el paciente debe elegir la hora');
        });

        Schema::table('auditoria_accesos', function (Blueprint $table) {
            $table->json('detalle')->nullable()->after('accion')->comment('Qué cambió (p. ej. medicamentos añadidos, modificados o suspendidos)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('auditoria_accesos', function (Blueprint $table) {
            $table->dropColumn('detalle');
        });

        Schema::table('pautas', function (Blueprint $table) {
            $table->dropColumn('horas_por_confirmar');
        });
    }
};
