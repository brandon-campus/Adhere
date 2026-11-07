<?php

namespace Database\Factories;

use App\Models\AuditoriaAcceso;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditoriaAcceso>
 */
class AuditoriaAccesoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->medico(),
            'paciente_id' => Paciente::factory(),
            'accion' => 'ver_ficha',
            'ip' => fake()->ipv4(),
        ];
    }
}
