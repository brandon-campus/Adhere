<?php

namespace App\Http\Requests\Clinico;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

/**
 * Ficha del paciente: "Añadir medicamento" o "Modificar" un medicamento. Mismas reglas que "Editar tratamiento",
 * pero con un solo medicamento por envío (el resto del tratamiento no se toca).
 */
class MedicamentoPacienteRequest extends EditarTratamientoRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'tratamientos' => ['required', 'array', 'size:1'],
            'seguimiento_app' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [...parent::after(), function (Validator $validator): void {
            // Al añadir, el resto del tratamiento no viaja en el formulario: se compara con lo que ya está en curso.
            $farmacoId = $this->input('tratamientos.0.farmaco_id');

            if ($this->route('tratamiento') === null && filled($farmacoId)
                && $this->route('paciente')->tratamientos()->where('activo', true)->where('farmaco_id', (int) $farmacoId)->exists()) {
                $validator->errors()->add('tratamientos.0.farmaco_id', __('Ese medicamento ya está en el tratamiento.'));
            }
        }];
    }

    /**
     * La fila enviada; al modificar, siempre la del medicamento de la ruta.
     *
     * @return array<string, mixed>
     */
    public function fila(): array
    {
        $fila = array_values($this->validated('tratamientos'))[0];
        $tratamiento = $this->route('tratamiento');

        return [...$fila, 'tratamiento_id' => $tratamiento?->id];
    }
}
