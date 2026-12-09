<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Seguimiento en la app" (panel clínico): apagado, el paciente no ve el medicamento en la app,
     * no se generan tomas y no cuenta para la adherencia. El profesional lo sigue viendo.
     */
    public function up(): void
    {
        Schema::table('tratamientos', function (Blueprint $table) {
            $table->boolean('seguimiento_app')->default(true)->after('activo')->comment('Apagado: oculto en la app del paciente, sin tomas ni adherencia');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tratamientos', function (Blueprint $table) {
            $table->dropColumn('seguimiento_app');
        });
    }
};
