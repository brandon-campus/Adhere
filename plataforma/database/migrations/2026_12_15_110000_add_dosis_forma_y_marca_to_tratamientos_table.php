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
        Schema::table('tratamientos', function (Blueprint $table) {
            $table->string('concentracion', 60)->nullable()->after('farmaco_id')->comment('Dosis del fármaco para este paciente (20 mg). Null = la de la biblioteca');
            $table->string('forma_farmaceutica', 30)->nullable()->after('concentracion');
            $table->string('nombre_comercial', 120)->nullable()->after('forma_farmaceutica')->comment('Marca que toma el paciente');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tratamientos', function (Blueprint $table) {
            $table->dropColumn(['concentracion', 'forma_farmaceutica', 'nombre_comercial']);
        });
    }
};
