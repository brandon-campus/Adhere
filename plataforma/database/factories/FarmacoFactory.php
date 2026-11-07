<?php

namespace Database\Factories;

use App\Models\Farmaco;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Farmaco>
 */
class FarmacoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre_comercial' => '[DEMO] '.ucfirst(fake()->unique()->word()),
            'principio_activo' => fake()->word(),
            'concentracion' => fake()->randomElement(['5 mg', '10 mg', '20 mg', '50 mg']),
            'unidades' => ['comprimido'],
            'para_que_sirve' => ['es' => '[DEMO] '.fake()->sentence()],
            'si_no_lo_tomo' => ['es' => '[DEMO] '.fake()->sentence()],
            'como_se_administra' => ['es' => '[DEMO] '.fake()->sentence()],
            'efectos_secundarios' => ['es' => '[DEMO] '.fake()->sentence()],
            'otras_formas' => ['es' => '[DEMO] '.fake()->sentence()],
            'dosis_olvidada' => ['es' => '[DEMO] '.fake()->sentence()],
            'fuente' => '[DEMO] Fuente pendiente',
            'revisado_at' => now()->toDateString(),
            'pendiente_revision' => false,
            'activo' => true,
        ];
    }
}
