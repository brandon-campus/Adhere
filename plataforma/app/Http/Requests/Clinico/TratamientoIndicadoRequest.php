<?php

namespace App\Http\Requests\Clinico;

use App\Enums\EstadoPaciente;
use App\Http\Requests\Concerns\ValidaDatosDelFarmaco;
use App\Http\Requests\Concerns\ValidaPautaPorMomentos;
use App\Support\Momentos;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Tratamiento indicado por el profesional a un paciente pendiente de registro.
 * Solo fármacos de la biblioteca; puede quedar vacío para que lo cargue el paciente.
 * La pauta es por momentos (Mañana · Tarde · Noche) con unidades; las horas las elige el paciente.
 */
class TratamientoIndicadoRequest extends FormRequest
{
    use ValidaDatosDelFarmaco, ValidaPautaPorMomentos;

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->validarPautasPorMomentos($validator, conHoras: false)];
    }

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
            ...$this->reglasDatosDelFarmaco(),
            'tratamientos.*.unidad' => ['required', Rule::in(config('adhere.unidades'))],
            // A demanda (sin pauta fija): se ignoran los momentos.
            'tratamientos.*.a_demanda' => ['nullable', 'boolean'],
            // Pauta Mañana · Tarde · Noche: unidades por momento (0, 0,5, 1, 2…); la hora la elige el paciente.
            'tratamientos.*.momentos' => ['required', 'array:'.implode(',', Momentos::MOMENTOS)],
            ...collect(Momentos::MOMENTOS)->mapWithKeys(fn (string $m): array => [
                "tratamientos.*.momentos.{$m}" => ['required', 'numeric', 'min:0', 'max:20', 'multiple_of:0.5'],
            ])->all(),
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
            ...$this->mensajesDatosDelFarmaco(),
            'tratamientos.*.farmaco_id.required' => __('Elige el medicamento en la biblioteca o quita la fila.'),
            'tratamientos.*.farmaco_id.distinct' => __('Has añadido el mismo medicamento dos veces.'),
            'tratamientos.*.momentos.*.multiple_of' => __('Las unidades van de media en media (0, 0,5, 1, 1,5…).'),
            'tratamientos.*.dias.required' => __('Elige al menos un día.'),
            'tratamientos.*.duracion_valor.required_unless' => __('Indica cuánto dura el tratamiento.'),
        ];
    }
}
