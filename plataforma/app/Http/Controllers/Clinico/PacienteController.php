<?php

namespace App\Http\Controllers\Clinico;

use App\Http\Controllers\Controller;
use App\Models\Paciente;
use App\Services\Ajustes;
use App\Services\ResumenClinico;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PacienteController extends Controller
{
    public function index(Request $request, ResumenClinico $resumen, Ajustes $ajustes): View
    {
        Gate::authorize('viewAny', Paciente::class);

        return view('clinico.pacientes.index', [
            'filas' => $resumen->listado($request->user()),
            'umbralBuena' => $ajustes->entero('umbral_buena'),
            'umbralMejorable' => $ajustes->entero('umbral_mejorable'),
            'periodoDias' => $ajustes->entero('periodo_adherencia_dias'),
        ]);
    }
}
