<?php

namespace App\Http\Requests\Paciente;

use App\Models\Tratamiento;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Solicitud del paciente sobre uno de sus tratamientos (parámetro de ruta `tratamiento`).
 * La pertenencia se comprueba antes de validar; para otro paciente, el recurso no existe.
 */
abstract class SolicitudDePaciente extends FormRequest
{
    public function authorize(): bool
    {
        $tratamiento = $this->route('tratamiento');

        return ! $tratamiento instanceof Tratamiento
            || $tratamiento->paciente_id === $this->user('paciente')?->id;
    }

    protected function failedAuthorization(): never
    {
        throw new NotFoundHttpException;
    }
}
