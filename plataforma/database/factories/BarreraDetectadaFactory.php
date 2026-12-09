<?php

namespace Database\Factories;

use App\Enums\EstadoBarreraDetectada;
use App\Models\BarreraDetectada;
use App\Models\Paciente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BarreraDetectada>
 */
class BarreraDetectadaFactory extends Factory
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
            'dimension' => 'Paciente',
            'subbarrera' => 'Olvido',
            'recomendacion' => '[DEMO] '.fake()->sentence(),
            'estado' => EstadoBarreraDetectada::Pendiente,
        ];
    }

    public function descartada(): static
    {
        return $this->state(['estado' => EstadoBarreraDetectada::Descartada]);
    }

    public function confirmada(): static
    {
        return $this->state(['estado' => EstadoBarreraDetectada::Confirmada]);
    }
}
