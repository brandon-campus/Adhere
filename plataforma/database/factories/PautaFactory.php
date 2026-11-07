<?php

namespace Database\Factories;

use App\Models\Pauta;
use App\Models\Tratamiento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pauta>
 */
class PautaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tratamiento_id' => Tratamiento::factory(),
            'horas' => ['08:00'],
            'dias' => [1, 2, 3, 4, 5, 6, 7],
            'inicio' => now()->toDateString(),
            'fin' => null,
        ];
    }

    /**
     * Pauta antigua conservada como histórico.
     */
    public function reemplazada(): static
    {
        return $this->state(fn (array $attributes): array => [
            'reemplazada_at' => now(),
        ]);
    }
}
