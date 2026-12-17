<?php

namespace Database\Factories;

use App\Enums\DimensionOms;
use App\Enums\MenuBarrera;
use App\Models\Barrera;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Barrera>
 */
class BarreraFactory extends Factory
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
            'dimension_oms' => fake()->randomElement(DimensionOms::cases()),
            'texto' => ['es' => '[DEMO] '.fake()->sentence(4)],
            'recomendacion' => ['es' => '[DEMO] '.fake()->sentence()],
            'sugerencia_medico' => ['es' => '[DEMO] '.fake()->sentence()],
            'menu' => MenuBarrera::Principal,
            'orden' => 0,
            'activa' => true,
        ];
    }
}
