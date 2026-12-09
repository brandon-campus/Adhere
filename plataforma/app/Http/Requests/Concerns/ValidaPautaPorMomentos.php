<?php

namespace App\Http\Requests\Concerns;

use App\Support\Momentos;
use Illuminate\Validation\Validator;

/**
 * Reglas comunes de la pauta Mañana · Tarde · Noche en una lista `tratamientos`:
 * al menos un momento con unidades y, si se piden horas, una hora distinta por momento con dosis.
 */
trait ValidaPautaPorMomentos
{
    protected function validarPautasPorMomentos(Validator $validator, bool $conHoras): void
    {
        foreach ((array) $this->input('tratamientos', []) as $i => $tratamiento) {
            // A demanda no lleva pauta: no se exigen unidades ni horas.
            if (! is_array($tratamiento) || ! array_key_exists('momentos', $tratamiento) || filter_var($tratamiento['a_demanda'] ?? false, FILTER_VALIDATE_BOOLEAN)
                || $validator->errors()->has("tratamientos.{$i}.momentos.*")) {
                continue;
            }

            $momentos = Momentos::normalizar(is_array($tratamiento['momentos']) ? $tratamiento['momentos'] : []);

            if (array_sum($momentos) <= 0) {
                $validator->errors()->add("tratamientos.{$i}.momentos", __('Indica al menos una unidad por la mañana, la tarde o la noche.'));

                continue;
            }

            if (! $conHoras) {
                continue;
            }

            $horas = collect(array_keys(array_filter($momentos)))
                ->map(fn (string $m): ?string => $tratamiento['horas_momentos'][$m] ?? null);

            if ($horas->contains(fn (?string $hora): bool => blank($hora))) {
                $validator->errors()->add("tratamientos.{$i}.horas_momentos", __('Elige la hora de cada momento.'));
            } elseif ($horas->map(fn (string $h): string => substr($h, 0, 5))->duplicates()->isNotEmpty()) {
                $validator->errors()->add("tratamientos.{$i}.horas_momentos", __('Cada momento necesita una hora distinta.'));
            }
        }
    }
}
