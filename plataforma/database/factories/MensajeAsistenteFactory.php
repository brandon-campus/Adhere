<?php

namespace Database\Factories;

use App\Models\ConversacionAsistente;
use App\Models\MensajeAsistente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MensajeAsistente>
 */
class MensajeAsistenteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'conversacion_id' => ConversacionAsistente::factory(),
            'rol' => 'paciente',
            'contenido' => fake()->sentence(),
            'derivacion_urgencia' => false,
        ];
    }
}
