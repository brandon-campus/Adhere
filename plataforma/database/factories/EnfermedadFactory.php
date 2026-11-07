<?php

namespace Database\Factories;

use App\Models\Enfermedad;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enfermedad>
 */
class EnfermedadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(2),
            'nombre' => ['es' => '[DEMO] '.fake()->words(2, true)],
            'activa' => true,
            'orden' => 0,
        ];
    }

    /**
     * Enfermedad del catálogo no habilitada en el piloto.
     */
    public function inactiva(): static
    {
        return $this->state(fn (array $attributes): array => [
            'activa' => false,
        ]);
    }
}
