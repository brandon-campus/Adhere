<?php

namespace Database\Factories;

use App\Models\Guia;
use App\Models\GuiaFragmento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuiaFragmento>
 */
class GuiaFragmentoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'guia_id' => Guia::factory(),
            'orden' => 1,
            'texto' => '[DEMO] '.fake()->paragraph(),
        ];
    }
}
