<?php

namespace App\Http\Requests\Paciente;

use App\Models\Tratamiento;
use App\Support\Momentos;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * "Modificar alarmas": horas, días y duración (PRD §5.3).
 * Con pauta por momentos (indicada por el profesional), el paciente elige la hora de cada momento con dosis;
 * las unidades no se cambian aquí.
 */
class PautaRequest extends SolicitudDePaciente
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $porMomentos = $this->porMomentos();

        return [
            'horas' => $porMomentos ? ['prohibited'] : ['required', 'array', 'min:1', 'max:8'],
            'horas.*' => ['required', 'date_format:H:i'],
            'horas_momentos' => $porMomentos ? ['required', 'array:'.implode(',', Momentos::MOMENTOS)] : ['prohibited'],
            ...collect($this->momentosConDosis())->mapWithKeys(fn (string $m): array => [
                "horas_momentos.{$m}" => ['required', 'date_format:H:i'],
            ])->all(),
            'dias' => ['required', 'array', 'min:1'],
            'dias.*' => ['integer', 'between:1,7'],
            'duracion_unidad' => ['required', Rule::in(['indefinido', 'dias', 'semanas', 'meses'])],
            'duracion_valor' => ['nullable', 'required_unless:duracion_unidad,indefinido', 'integer', 'between:1,365'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $horas = collect($this->momentosConDosis())->map(fn (string $m): string => substr((string) $this->input("horas_momentos.{$m}"), 0, 5));

            if ($this->porMomentos() && ! $validator->errors()->has('horas_momentos.*') && $horas->duplicates()->isNotEmpty()) {
                $validator->errors()->add('horas_momentos', __('Cada momento necesita una hora distinta.'));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'horas.required' => __('Indica al menos una hora.'),
            'horas_momentos.*.required' => __('Elige la hora de cada momento.'),
            'dias.required' => __('Elige al menos un día.'),
            'duracion_valor.required_unless' => __('Indica cuánto dura el tratamiento.'),
        ];
    }

    private function porMomentos(): bool
    {
        $tratamiento = $this->route('tratamiento');

        return $tratamiento instanceof Tratamiento && (bool) $tratamiento->pautaVigente?->porMomentos();
    }

    /**
     * @return list<string>
     */
    private function momentosConDosis(): array
    {
        if (! $this->porMomentos()) {
            return [];
        }

        return array_keys(array_filter(Momentos::normalizar($this->route('tratamiento')->pautaVigente->momentos)));
    }
}
