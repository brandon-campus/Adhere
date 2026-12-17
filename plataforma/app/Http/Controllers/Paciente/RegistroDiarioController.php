<?php

namespace App\Http\Controllers\Paciente;

use App\Enums\EstadoToma;
use App\Http\Controllers\Controller;
use App\Http\Requests\Paciente\RegistroDiarioRequest;
use App\Models\Barrera;
use App\Models\Toma;
use App\Services\InicioPaciente;
use App\Services\RegistroDeTomas;
use App\Support\Momentos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Registro de todas las tomas del día a la vez, para quien recibe un solo aviso diario.
 */
class RegistroDiarioController extends Controller
{
    public function create(Request $request, InicioPaciente $inicio): View|RedirectResponse
    {
        $tomas = $inicio->tomasDeHoy($request->user('paciente'))
            ->reject(fn (Toma $toma): bool => $toma->extra || $toma->a_demanda);

        if (! $tomas->contains(fn (Toma $toma): bool => $toma->sinRespuesta())) {
            return redirect()->route('paciente.inicio');
        }

        return view('paciente.registro-diario', [
            'grupos' => $tomas->groupBy(fn (Toma $toma): string => Momentos::deHora($toma->programada_para->format('H:i'))),
            'opciones' => Barrera::opcionesPaciente(),
        ]);
    }

    public function store(RegistroDiarioRequest $request, RegistroDeTomas $registro): RedirectResponse
    {
        $paciente = $request->user('paciente');
        $ids = array_keys($request->validated('tomas'));

        // Una toma solo la registra su propio paciente. Para cualquier otro, no existe.
        abort_unless($paciente->tomas()->whereKey($ids)->count() === count($ids), 404);

        $registradas = $registro->registrarVarias($paciente, $request->respuestas());

        if ($registradas === []) {
            return redirect()->route('paciente.inicio')->with('aviso', __('No se ha registrado ninguna toma.'));
        }

        return redirect()->route('paciente.registro-diario.resultado')->with('registro_diario', $registradas);
    }

    public function resultado(Request $request): View
    {
        return view('paciente.barreras.resultado', [
            // Al recargar la página ya no hay tomas en la sesión: queda solo el agradecimiento.
            'tomas' => $request->user('paciente')->tomas()
                ->whereKey(session('registro_diario', []))
                ->where('estado', EstadoToma::NoTomada)
                ->with(['tratamiento.farmaco', 'reportesBarrera.barrera'])
                ->get(),
        ]);
    }
}
