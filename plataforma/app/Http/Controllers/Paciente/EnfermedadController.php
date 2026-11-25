<?php

namespace App\Http\Controllers\Paciente;

use App\Enums\TipoContenido;
use App\Http\Controllers\Controller;
use App\Models\Contenido;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pestaña Mi enfermedad (PRD §5.5): contenidos por enfermedad cargados desde administración.
 */
class EnfermedadController extends Controller
{
    public function __invoke(Request $request): View
    {
        $enfermedades = $request->user('paciente')->enfermedades()
            ->with(['contenidos' => fn (HasMany $q): HasMany => $q->where('activo', true)->orderBy('orden')])
            ->orderBy('orden')
            ->get()
            ->each(fn ($enfermedad) => $enfermedad->setRelation(
                'contenidos',
                // Un audio sin archivo cargado no se muestra (PRD §5.5).
                $enfermedad->contenidos->reject(fn (Contenido $c): bool => $c->tipo === TipoContenido::Audio && blank($c->url))->values(),
            ));

        return view('paciente.enfermedad', ['enfermedades' => $enfermedades]);
    }
}
