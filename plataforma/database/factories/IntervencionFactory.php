<?php

namespace Database\Factories;

use App\Models\Intervencion;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Intervencion>
 */
class IntervencionFactory extends Factory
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
            'user_id' => User::factory()->medico(),
            'fecha' => now()->toDateString(),
            'texto' => '[DEMO] '.fake()->sentence(),
        ];
    }
}
