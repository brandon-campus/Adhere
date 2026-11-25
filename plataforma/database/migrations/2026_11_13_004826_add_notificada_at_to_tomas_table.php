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
        Schema::table('tomas', function (Blueprint $table) {
            $table->timestamp('notificada_at')->nullable()->after('origen')->comment('Aviso push enviado (evita repetirlo)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tomas', function (Blueprint $table) {
            $table->dropColumn('notificada_at');
        });
    }
};
