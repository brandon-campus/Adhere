<?php

namespace Database\Factories;

use App\Models\ConversacionAsistente;
use App\Models\Paciente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConversacionAsistente>
 */
class ConversacionAsistenteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'paciente_id' => Paciente::factory(),
        ];
    }
}
