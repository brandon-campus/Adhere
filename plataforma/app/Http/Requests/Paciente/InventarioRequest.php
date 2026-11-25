<?php

namespace App\Http\Requests\Paciente;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Unidades de medicamento que el paciente tiene en casa.
 */
class InventarioRequest extends SolicitudDePaciente
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'inventario' => ['required', 'integer', 'between:0,9999'],
        ];
    }
}
