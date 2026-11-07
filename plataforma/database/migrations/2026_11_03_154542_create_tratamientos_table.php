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
        Schema::create('tratamientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('farmaco_id')->constrained('farmacos');
            $table->decimal('cantidad', 5, 2)->default(1)->comment('Cantidad por toma');
            $table->string('unidad', 20)->default('comprimido');
            $table->integer('inventario')->nullable()->comment('Unidades disponibles. Se descuenta en cada toma registrada');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tratamientos');
    }
};
