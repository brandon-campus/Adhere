<?php

namespace App\Http\Requests\Paciente;

use App\Enums\TipoNotificacion;
use App\Enums\Vista;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Ajustes de la app: avisos, idioma, tipo de pantalla y tamaño de letra (PRD §5.6).
 */
class AjustesRequest extends SolicitudDePaciente
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tipo_notificacion' => ['required', Rule::enum(TipoNotificacion::class)],
            'idioma' => ['required', Rule::in(config('adhere.idiomas'))],
            'vista' => ['required', Rule::enum(Vista::class)],
            'tamano_letra' => ['required', 'integer', 'max:26', $this->input('vista') === Vista::Simple->value ? 'min:18' : 'min:14'],
        ];
    }
}
