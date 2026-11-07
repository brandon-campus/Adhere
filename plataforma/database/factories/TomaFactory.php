<?php

namespace Database\Factories;

use App\Enums\EstadoToma;
use App\Enums\OrigenToma;
use App\Models\Toma;
use App\Models\Tratamiento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Toma>
 */
class TomaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tratamiento_id' => Tratamiento::factory(),
            'programada_para' => now()->subDay()->setTime(8, 0),
            'estado' => EstadoToma::Pendiente,
        ];
    }

    /**
     * Registrada por el paciente como tomada.
     */
    public function tomada(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => EstadoToma::Tomada,
            'registrada_en' => now(),
            'origen' => OrigenToma::App,
        ]);
    }

    /**
     * El paciente indicó que no la tomó.
     */
    public function noTomada(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => EstadoToma::NoTomada,
            'registrada_en' => now(),
            'origen' => OrigenToma::App,
        ]);
    }

    /**
     * Vencida sin respuesta del paciente.
     */
    public function sinRegistro(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => EstadoToma::SinRegistro,
        ]);
    }
}
