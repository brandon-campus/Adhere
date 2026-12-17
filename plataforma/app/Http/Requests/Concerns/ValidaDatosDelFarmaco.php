<?php

namespace App\Http\Requests\Concerns;

use App\Enums\FormaFarmaceutica;
use Illuminate\Validation\Rule;

/**
 * Reglas comunes de lo que indica el profesional sobre el fármaco en una lista `tratamientos`:
 * dosis (obligatoria al añadirlo), forma farmacéutica y nombre comercial.
 */
trait ValidaDatosDelFarmaco
{
    /**
     * @return array<string, array<mixed>>
     */
    protected function reglasDatosDelFarmaco(): array
    {
        return [
            // Un medicamento ya en curso puede no tener dosis: no se bloquea el cambio de su pauta.
            'tratamientos.*.concentracion' => ['nullable', 'required_without:tratamientos.*.tratamiento_id', 'string', 'max:60', 'regex:/\d/'],
            'tratamientos.*.forma_farmaceutica' => ['nullable', Rule::enum(FormaFarmaceutica::class)],
            'tratamientos.*.nombre_comercial' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function mensajesDatosDelFarmaco(): array
    {
        return [
            'tratamientos.*.concentracion.required_without' => __('Indica la dosis de cada medicamento (por ejemplo, 20 mg).'),
            'tratamientos.*.concentracion.regex' => __('La dosis debe incluir un número (por ejemplo, 20 mg).'),
        ];
    }
}
