<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Horarios indicados por el profesional al precargar la medicación de un paciente pendiente.
     * El paciente los confirma o los cambia al registrarse; entonces se crea la pauta real.
     */
    public function up(): void
    {
        Schema::table('tratamientos', function (Blueprint $table) {
            $table->json('pauta_propuesta')->nullable()->after('inventario')->comment('{horas, dias, duracion_valor, duracion_unidad} indicados por el profesional');
        });
    }

    public function down(): void
    {
        Schema::table('tratamientos', function (Blueprint $table) {
            $table->dropColumn('pauta_propuesta');
        });
    }
};
