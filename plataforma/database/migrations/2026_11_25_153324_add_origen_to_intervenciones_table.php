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
        // Las intervenciones pueden venir del profesional (con autor) o del asistente de Adhere (sin autor).
        Schema::table('intervenciones', function (Blueprint $table) {
            $table->string('origen', 20)->default('profesional')->after('paciente_id');
            $table->foreignId('tratamiento_id')->nullable()->after('origen')->constrained('tratamientos')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->change();
            $table->index(['paciente_id', 'origen', 'fecha']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('intervenciones', function (Blueprint $table) {
            $table->dropIndex(['paciente_id', 'origen', 'fecha']);
            $table->dropConstrainedForeignId('tratamiento_id');
            $table->dropColumn('origen');
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};
