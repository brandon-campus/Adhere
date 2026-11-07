<?php

namespace Database\Factories;

use App\Enums\EstadoPaciente;
use App\Enums\TipoNotificacion;
use App\Enums\Vista;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Paciente>
 */
class PacienteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo' => 'PAC-'.fake()->unique()->bothify('???-###'),
            'medico_id' => User::factory()->medico(),
            'centro_id' => fn (array $attributes) => User::find($attributes['medico_id'])->centro_id,
            'estado' => EstadoPaciente::Activo,
            'vista' => Vista::Completa,
            'tamano_letra' => 16,
            'idioma' => 'es',
            'tipo_notificacion' => TipoNotificacion::Toma,
            'vinculado_at' => now(),
        ];
    }

    /**
     * Código generado por el profesional, todavía no canjeado en la app.
     */
    public function pendiente(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => EstadoPaciente::Pendiente,
            'vinculado_at' => null,
        ]);
    }

    /**
     * Paciente desactivado por el profesional.
     */
    public function inactivo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => EstadoPaciente::Inactivo,
            'desactivado_at' => now(),
        ]);
    }
}
