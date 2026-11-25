<?php

namespace App\Http\Requests\Paciente;

use App\Enums\TipoNotificacion;
use App\Enums\Vista;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Paso 2 del registro: tipo de pantalla, letra, avisos y medicamentos con su horario.
 */
class ConfiguracionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'vista' => ['required', Rule::enum(Vista::class)],
            'tamano_letra' => ['required', 'integer', 'max:26', $this->input('vista') === Vista::Simple->value ? 'min:18' : 'min:14'],
            'tipo_notificacion' => ['required', Rule::enum(TipoNotificacion::class)],
            'tratamientos' => ['required', 'array', 'min:1', 'max:10'],
            'tratamientos.*.farmaco_id' => ['nullable', 'integer', Rule::exists('farmacos', 'id')->where('activo', true)->where('pendiente_revision', false)],
            'tratamientos.*.nombre_libre' => ['nullable', 'required_without:tratamientos.*.farmaco_id', 'string', 'max:120'],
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
            'tratamientos.required' => __('Añade al menos un medicamento.'),
            'tratamientos.*.nombre_libre.required_without' => __('Elige el medicamento o escribe su nombre.'),
            'tratamientos.*.horas.required' => __('Indica al menos una hora.'),
            'tratamientos.*.dias.required' => __('Elige al menos un día.'),
            'tratamientos.*.duracion_valor.required_unless' => __('Indica cuánto dura el tratamiento.'),
        ];
    }
}
