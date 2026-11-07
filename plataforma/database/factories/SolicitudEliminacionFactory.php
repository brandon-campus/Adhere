<?php

namespace Database\Factories;

use App\Models\Paciente;
use App\Models\SolicitudEliminacion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SolicitudEliminacion>
 */
class SolicitudEliminacionFactory extends Factory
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
            'codigo_paciente' => fn (array $attributes) => Paciente::find($attributes['paciente_id'])->codigo,
            'estado' => 'pendiente',
        ];
    }
}
