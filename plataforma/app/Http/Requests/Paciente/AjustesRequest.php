<?php

namespace App\Http\Requests\Paciente;

use App\Enums\TipoNotificacion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Ajustes de la app: avisos, idioma y tamaño de letra (PRD §5.6).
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
            'tamano_letra' => ['required', 'integer', 'between:14,26'],
        ];
    }
}
