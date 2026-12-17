<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ya no hay vista sencilla (todos usan la completa) ni aviso cada 15 días (pasa a semanal).
     */
    public function up(): void
    {
        DB::table('pacientes')->where('tipo_notificacion', 'quincenal')->update(['tipo_notificacion' => 'semanal']);

        Schema::table('pacientes', function (Blueprint $table) {
            $table->dropColumn('vista');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pacientes', function (Blueprint $table) {
            $table->string('vista', 20)->default('completa')->after('estado');
        });
    }
};
