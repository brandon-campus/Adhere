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
 * El profesional edita el tratamiento de un paciente ya registrado. Las filas con `tratamiento_id` son medicamentos
 * en curso (no se puede cambiar el fármaco; si se quitan, se suspenden); las demás son medicamentos nuevos de la biblioteca.
 */
class EditarTratamientoRequest extends FormRequest
{
    use ValidaDatosDelFarmaco, ValidaPautaPorMomentos;

    public function authorize(): bool
    {
        $paciente = $this->route('paciente');

        return $paciente->estado === EstadoPaciente::Activo && $this->user()->can('update', $paciente);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $paciente = $this->route('paciente');

        return [
            'tratamientos' => ['nullable', 'array', 'max:15'],
            'tratamientos.*.tratamiento_id' => [
                'nullable', 'integer', 'distinct',
                Rule::exists('tratamientos', 'id')->where('paciente_id', $paciente->id)->where('activo', true),
            ],
            'tratamientos.*.farmaco_id' => [
                'nullable', 'required_without:tratamientos.*.tratamiento_id', 'integer',
                Rule::exists('farmacos', 'id')->where('activo', true)->where('pendiente_revision', false),
            ],
            ...$this->reglasDatosDelFarmaco(),
            'tratamientos.*.unidad' => ['required', Rule::in(config('adhere.unidades'))],
            'tratamientos.*.a_demanda' => ['nullable', 'boolean'],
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
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $this->validarPautasPorMomentos($validator, conHoras: false);

            // Un medicamento nuevo no puede repetir uno que el paciente ya tiene en curso (o añadido dos veces).
            $paciente = $this->route('paciente');
            $enCurso = $paciente->tratamientos()->where('activo', true)
                ->whereIn('id', collect($this->input('tratamientos', []))->pluck('tratamiento_id')->filter())
                ->pluck('farmaco_id');
            $vistos = $enCurso->map(fn ($id): int => (int) $id)->all();

            foreach ((array) $this->input('tratamientos', []) as $i => $fila) {
                if (! is_array($fila) || filled($fila['tratamiento_id'] ?? null) || blank($fila['farmaco_id'] ?? null)) {
                    continue;
                }

                if (in_array((int) $fila['farmaco_id'], $vistos, true)) {
                    $validator->errors()->add("tratamientos.{$i}.farmaco_id", __('Ese medicamento ya está en el tratamiento.'));
                }

                $vistos[] = (int) $fila['farmaco_id'];
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->mensajesDatosDelFarmaco(),
            'tratamientos.*.farmaco_id.required_without' => __('Elige el medicamento en la biblioteca o quita la fila.'),
            'tratamientos.*.momentos.*.multiple_of' => __('Las unidades van de media en media (0, 0,5, 1, 1,5…).'),
            'tratamientos.*.dias.required' => __('Elige al menos un día.'),
            'tratamientos.*.duracion_valor.required_unless' => __('Indica cuánto dura el tratamiento.'),
        ];
    }
}
