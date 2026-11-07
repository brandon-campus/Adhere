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
        Schema::create('avisos_legales', function (Blueprint $table) {
            $table->id();
            $table->string('version', 30)->unique();
            $table->json('contenido')->comment('Traducible');
            $table->timestamp('publicado_at')->nullable()->comment('El vigente es el último publicado');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('avisos_legales');
    }
};
