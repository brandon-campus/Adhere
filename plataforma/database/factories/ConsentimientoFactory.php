<?php

namespace Database\Factories;

use App\Models\AvisoLegal;
use App\Models\Consentimiento;
use App\Models\Paciente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consentimiento>
 */
class ConsentimientoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'paciente_id' => Paciente::factory(),
            'aviso_legal_id' => AvisoLegal::factory(),
            'aceptado_at' => now(),
        ];
    }
}
