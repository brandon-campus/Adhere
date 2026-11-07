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
        Schema::create('toma_barrera', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toma_id')->constrained('tomas')->cascadeOnDelete();
            $table->foreignId('barrera_id')->nullable()->comment('null = "Otro motivo"')->constrained('barreras')->nullOnDelete();
            $table->text('texto_libre')->nullable()->comment('Cifrado');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('toma_barrera');
    }
};
