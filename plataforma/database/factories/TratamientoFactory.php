<?php

namespace Database\Factories;

use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Tratamiento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tratamiento>
 */
class TratamientoFactory extends Factory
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
            'farmaco_id' => Farmaco::factory(),
            'cantidad' => 1,
            'unidad' => 'comprimido',
            'inventario' => null,
            'activo' => true,
        ];
    }
}
