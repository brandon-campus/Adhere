<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Profesión del profesional sanitario. Es informativa: los permisos dependen solo de `rol`.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('profesion')->nullable()->after('rol')->comment('medicina, enfermeria o farmacia; no afecta a los permisos');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('profesion');
        });
    }
};
