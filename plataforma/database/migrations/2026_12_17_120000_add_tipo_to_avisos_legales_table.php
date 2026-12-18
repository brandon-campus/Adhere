<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Separa el aviso legal de la política de privacidad. Los textos que ya existían describen el
     * tratamiento de datos y son los que aceptaron los pacientes: pasan a ser política de privacidad.
     */
    public function up(): void
    {
        Schema::table('avisos_legales', function (Blueprint $table) {
            $table->string('tipo', 20)->default('privacidad')->after('id');
            $table->dropUnique(['version']);
            $table->unique(['tipo', 'version']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('avisos_legales', function (Blueprint $table) {
            $table->dropUnique(['tipo', 'version']);
            $table->dropColumn('tipo');
            $table->unique('version');
        });
    }
};
