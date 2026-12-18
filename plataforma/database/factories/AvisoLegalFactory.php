<?php

namespace Database\Factories;

use App\Enums\TipoDocumentoLegal;
use App\Models\AvisoLegal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AvisoLegal>
 */
class AvisoLegalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tipo' => TipoDocumentoLegal::Privacidad,
            'version' => fake()->unique()->numerify('v#.#.#'),
            'contenido' => ['es' => '[DEMO] '.fake()->paragraph()],
            'publicado_at' => now(),
        ];
    }
}
