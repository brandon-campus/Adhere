<?php

namespace App\Http\Requests\Clinico;

use App\Enums\EstadoPaciente;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tratamiento indicado por el profesional a un paciente pendiente de registro.
 * Solo fármacos de la biblioteca; puede quedar vacío para que lo cargue el paciente.
 */
class TratamientoIndicadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $paciente = $this->route('paciente');

        return $paciente->estado === EstadoPaciente::Pendiente && $this->user()->can('update', $paciente);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enfermedades' => ['nullable', 'array'],
            'enfermedades.*' => ['integer', Rule::exists('enfermedades', 'id')->where('activa', true)],
            'tratamientos' => ['nullable', 'array', 'max:10'],
            'tratamientos.*.farmaco_id' => ['required', 'integer', 'distinct', Rule::exists('farmacos', 'id')->where('activo', true)->where('pendiente_revision', false)],
            'tratamientos.*.cantidad' => ['required', 'numeric', 'min:0.5', 'max:20'],
            'tratamientos.*.unidad' => ['required', Rule::in(config('adhere.unidades'))],
            'tratamientos.*.horas' => ['required', 'array', 'min:1', 'max:8'],
            'tratamientos.*.horas.*' => ['required', 'date_format:H:i'],
            'tratamientos.*.dias' => ['required', 'array', 'min:1'],
            'tratamientos.*.dias.*' => ['integer', 'between:1,7'],
            'tratamientos.*.duracion_unidad' => ['required', Rule::in(['indefinido', 'dias', 'semanas', 'meses'])],
            'tratamientos.*.duracion_valor' => ['nullable', 'required_unless:tratamientos.*.duracion_unidad,indefinido', 'integer', 'between:1,365'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tratamientos.*.farmaco_id.required' => __('Elige el medicamento en la biblioteca o quita la fila.'),
            'tratamientos.*.farmaco_id.distinct' => __('Has añadido el mismo medicamento dos veces.'),
            'tratamientos.*.horas.required' => __('Indica al menos una hora.'),
            'tratamientos.*.dias.required' => __('Elige al menos un día.'),
            'tratamientos.*.duracion_valor.required_unless' => __('Indica cuánto dura el tratamiento.'),
        ];
    }
}
