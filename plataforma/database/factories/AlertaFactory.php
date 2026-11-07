<?php

namespace Database\Factories;

use App\Enums\TipoAlerta;
use App\Models\Alerta;
use App\Models\Paciente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alerta>
 */
class AlertaFactory extends Factory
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
            'tipo' => TipoAlerta::Critica,
            'clave' => fn (array $attributes) => 'critica',
            'detalle' => [],
        ];
    }
}
