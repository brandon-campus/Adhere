<?php

namespace App\Http\Controllers\Paciente;

use App\Enums\EstadoToma;
use App\Http\Controllers\Controller;
use App\Http\Requests\Paciente\InventarioRequest;
use App\Http\Requests\Paciente\PautaRequest;
use App\Models\Tratamiento;
use App\Services\Ajustes;
use App\Services\InicioPaciente;
use App\Services\PlanTratamientos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pestaña Tratamiento (PRD §5.3): información del fármaco, inventario, dosis olvidada, horario, pauta y suplementos.
 */
class TratamientoController extends Controller
{
    public function index(Request $request, Ajustes $ajustes): View
    {
        $tratamientos = $request->user('paciente')->tratamientos()
            ->enSeguimiento()
            ->with(['farmaco', 'pautaVigente'])
            ->orderBy('id')
            ->get();

        $actual = $tratamientos->firstWhere('id', $request->integer('t')) ?? $tratamientos->first();

        return view('paciente.tratamiento', [
            'tratamientos' => $tratamientos,
            'suplementos' => $request->user('paciente')->suplementos()->oldest('id')->get(),
            'actual' => $actual,
            'diasInventario' => $actual ? InicioPaciente::diasDeInventario($actual) : null,
            'umbralInventario' => $ajustes->entero('dias_aviso_inventario'),
            'olvidadas' => $actual?->tomas()
                ->whereIn('estado', [EstadoToma::Pendiente, EstadoToma::SinRegistro])
                ->whereBetween('programada_para', [today()->subDay(), now()])
                ->orderBy('programada_para')
                ->get() ?? collect(),
        ]);
    }

    public function inventario(InventarioRequest $request, Tratamiento $tratamiento): RedirectResponse
    {
        $tratamiento->update(['inventario' => $request->validated('inventario')]);

        return redirect()->route('paciente.tratamiento', ['t' => $tratamiento->id])
            ->with('estado', __('Inventario actualizado.'));
    }

    public function pauta(PautaRequest $request, Tratamiento $tratamiento, PlanTratamientos $plan): RedirectResponse
    {
        $plan->cambiarPauta($tratamiento, $request->validated());

        return redirect()->route('paciente.tratamiento', ['t' => $tratamiento->id])
            ->with('estado', __('Horario guardado.'));
    }
}
