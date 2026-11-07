<?php

namespace Database\Factories;

use App\Models\Barrera;
use App\Models\Toma;
use App\Models\TomaBarrera;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TomaBarrera>
 */
class TomaBarreraFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'toma_id' => Toma::factory()->noTomada(),
            'barrera_id' => Barrera::factory(),
            'texto_libre' => null,
        ];
    }
}
