<?php

namespace Database\Factories;

use App\Enums\TipoContenido;
use App\Models\Contenido;
use App\Models\Enfermedad;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contenido>
 */
class ContenidoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enfermedad_id' => Enfermedad::factory(),
            'tipo' => TipoContenido::Texto,
            'titulo' => ['es' => '[DEMO] '.fake()->sentence(4)],
            'cuerpo' => ['es' => '[DEMO] '.fake()->paragraph()],
            'orden' => 0,
            'activo' => true,
        ];
    }
}
