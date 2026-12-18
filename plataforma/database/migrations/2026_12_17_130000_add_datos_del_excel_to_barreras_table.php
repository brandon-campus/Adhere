<?php

use Database\Seeders\BarrerasDetalleSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Columnas del Excel de barreras que faltaban. Si el catálogo ya está cargado, se completan al desplegar.
     */
    public function up(): void
    {
        Schema::table('barreras', function (Blueprint $table) {
            $table->string('tipo_no_adherencia', 20)->nullable()->after('dimension_oms');
            $table->text('frases_ejemplo')->nullable()->after('sugerencia_medico')->comment('Referencia: frases de pacientes');
            $table->text('palabras_clave')->nullable()->after('frases_ejemplo')->comment('Referencia: separadas por comas');
        });

        (new BarrerasDetalleSeeder)->run();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('barreras', function (Blueprint $table) {
            $table->dropColumn(['tipo_no_adherencia', 'frases_ejemplo', 'palabras_clave']);
        });
    }
};
