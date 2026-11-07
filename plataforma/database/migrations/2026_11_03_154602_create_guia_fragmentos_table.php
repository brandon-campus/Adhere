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
        // Fragmentos indexados para el RAG (búsqueda vectorial en PHP + FULLTEXT como respaldo).
        Schema::create('guia_fragmentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guia_id')->constrained('guias')->cascadeOnDelete();
            $table->unsignedInteger('orden');
            $table->longText('texto');
            $table->longText('embedding')->nullable()->comment('Vector serializado; la similitud se calcula en PHP');
            $table->timestamps();
            $table->fullText('texto');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guia_fragmentos');
    }
};
