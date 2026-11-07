<?php

namespace Database\Factories;

use App\Models\Centro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Centro>
 */
class CentroFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => '[DEMO] '.fake()->unique()->company(),
            'codigo' => strtoupper(fake()->unique()->lexify('???')),
            'activo' => true,
        ];
    }
}
