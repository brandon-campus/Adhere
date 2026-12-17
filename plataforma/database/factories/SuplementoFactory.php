<?php

namespace Database\Factories;

use App\Models\Paciente;
use App\Models\Suplemento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Suplemento>
 */
class SuplementoFactory extends Factory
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
            'nombre' => '[DEMO] '.fake()->word(),
        ];
    }
}
