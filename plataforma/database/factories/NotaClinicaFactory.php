<?php

namespace Database\Factories;

use App\Models\NotaClinica;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotaClinica>
 */
class NotaClinicaFactory extends Factory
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
            'user_id' => User::factory()->medico(),
            'texto' => '[DEMO] '.fake()->sentence(),
        ];
    }
}
