<?php

namespace Database\Factories;

use App\Models\Guia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guia>
 */
class GuiaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'titulo' => '[DEMO] '.fake()->sentence(3),
            'archivo' => 'guias/demo.pdf',
            'idioma' => 'es',
            'activa' => true,
        ];
    }
}
