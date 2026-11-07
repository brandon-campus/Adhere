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
        // Datos mínimos del paciente (PRD §4.2).
        Schema::create('pacientes', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique()->comment('PAC-XXX-NNN. El nombre NUNCA se guarda en el servidor');
            $table->foreignId('centro_id')->constrained('centros');
            $table->foreignId('medico_id')->constrained('users');
            $table->string('estado', 20)->default('pendiente');
            $table->string('vista', 20)->default('completa');
            $table->unsignedTinyInteger('tamano_letra')->default(16);
            $table->string('idioma', 5)->default('es');
            $table->string('tipo_notificacion', 20)->default('toma');
            $table->string('pin_hash')->nullable()->comment('PIN de recuperación (hash)');
            $table->text('telefono')->nullable()->comment('Cifrado. Opcional y desactivable [A CONFIRMAR]');
            $table->string('dispositivo_token_hash', 64)->nullable()->comment('SHA-256 del token del dispositivo vinculado');
            $table->timestamp('vinculado_at')->nullable();
            $table->timestamp('ultima_actividad_at')->nullable();
            $table->timestamp('desactivado_at')->nullable();
            $table->timestamps();
            $table->index(['centro_id', 'medico_id', 'estado']);
        });

        Schema::create('paciente_enfermedad', function (Blueprint $table) {
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('enfermedad_id')->constrained('enfermedades')->cascadeOnDelete();
            $table->primary(['paciente_id', 'enfermedad_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('paciente_enfermedad');
        Schema::dropIfExists('pacientes');
    }
};
