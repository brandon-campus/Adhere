<?php

namespace App\Http\Requests\Paciente;

use App\Enums\EstadoPaciente;
use App\Enums\TipoNotificacion;
use App\Http\Requests\Concerns\ValidaPautaPorMomentos;
use App\Models\Paciente;
use App\Services\TratamientoIndicado;
use App\Support\Momentos;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Paso 2 del registro: letra, avisos, medicamentos con su horario y suplementos.
 * De lo que indicó el profesional solo se aceptan las horas que elige el paciente; lo que añade el paciente
 * lleva cantidad y horas libres.
 */
class ConfiguracionRequest extends FormRequest
{
    use ValidaPautaPorMomentos;

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->validarPautasPorMomentos($validator, conHoras: true)];
    }

    /**
     * La pauta indicada por el profesional manda sobre lo que envíe el formulario.
     */
    protected function prepareForValidation(): void
    {
        $paciente = Paciente::query()->find($this->session()->get('onboarding.perfil.paciente_id'));
        $enviados = $this->input('tratamientos');

        if ($paciente?->estado === EstadoPaciente::Pendiente) {
            $indicado = app(TratamientoIndicado::class);

            $this->merge(['tratamientos' => $indicado->fijar($indicado->propuesta($paciente), is_array($enviados) ? $enviados : [])]);
        }
    }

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
            'tamano_letra' => ['required', 'integer', 'between:14,26'],
            'tipo_notificacion' => ['required', Rule::enum(TipoNotificacion::class)],
            'tratamientos' => ['required', 'array', 'min:1', 'max:10'],
            'tratamientos.*.farmaco_id' => ['nullable', 'integer', Rule::exists('farmacos', 'id')->where('activo', true)->where('pendiente_revision', false)],
            'tratamientos.*.nombre_libre' => ['nullable', 'required_without:tratamientos.*.farmaco_id', 'string', 'max:120'],
            'tratamientos.*.unidad' => ['required', Rule::in(config('adhere.unidades'))],
            // Configurado por el paciente: cantidad y horas libres.
            'tratamientos.*.cantidad' => ['nullable', 'required_without_all:tratamientos.*.momentos,tratamientos.*.a_demanda', 'numeric', 'min:0.5', 'max:20'],
            'tratamientos.*.horas' => ['nullable', 'required_without_all:tratamientos.*.momentos,tratamientos.*.a_demanda', 'array', 'min:1', 'max:8'],
            // Indicado por el profesional a demanda (sin pauta fija): sin horas.
            'tratamientos.*.a_demanda' => ['nullable', 'boolean'],
            'tratamientos.*.horas.*' => ['required', 'date_format:H:i'],
            // Indicado por el profesional: pauta por momentos y una hora elegida por el paciente para cada momento.
            'tratamientos.*.momentos' => ['nullable', 'array:'.implode(',', Momentos::MOMENTOS)],
            'tratamientos.*.momentos.*' => ['numeric', 'min:0', 'max:20', 'multiple_of:0.5'],
            'tratamientos.*.horas_momentos' => ['nullable', 'array:'.implode(',', Momentos::MOMENTOS)],
            'tratamientos.*.horas_momentos.*' => ['nullable', 'date_format:H:i'],
            'tratamientos.*.dias' => ['required', 'array', 'min:1'],
            'tratamientos.*.dias.*' => ['integer', 'between:1,7'],
            'tratamientos.*.duracion_unidad' => ['required', Rule::in(['indefinido', 'dias', 'semanas', 'meses'])],
            'tratamientos.*.duracion_valor' => ['nullable', 'required_unless:tratamientos.*.duracion_unidad,indefinido', 'integer', 'between:1,365'],
            'suplementos' => ['nullable', 'array', 'max:10'],
            'suplementos.*' => ['nullable', 'string', 'max:120'],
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
            'tratamientos.*.horas.required_without' => __('Indica al menos una hora.'),
            'tratamientos.*.cantidad.required_without' => __('Indica la cantidad por toma.'),
            'tratamientos.*.dias.required' => __('Elige al menos un día.'),
            'tratamientos.*.duracion_valor.required_unless' => __('Indica cuánto dura el tratamiento.'),
        ];
    }
}
