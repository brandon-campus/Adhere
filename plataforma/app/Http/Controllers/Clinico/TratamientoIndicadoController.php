<?php

namespace App\Http\Controllers\Clinico;

use App\Enums\EstadoPaciente;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clinico\TratamientoIndicadoRequest;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Services\TratamientoIndicado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * El profesional indica enfermedades y medicación (con horarios) a un paciente
 * que aún no se ha registrado. El paciente lo verá precargado y podrá cambiarlo.
 */
class TratamientoIndicadoController extends Controller
{
    public function edit(Paciente $paciente, TratamientoIndicado $indicado): View
    {
        Gate::authorize('update', $paciente);
        abort_unless($paciente->estado === EstadoPaciente::Pendiente, 403, __('El paciente ya se registró: su tratamiento lo gestiona desde la app.'));

        return view('clinico.pacientes.tratamiento-indicado', [
            'paciente' => $paciente,
            'enfermedades' => Enfermedad::query()->activas()->get(),
            'farmacos' => Farmaco::query()
                ->where('activo', true)
                ->where('pendiente_revision', false)
                ->with('enfermedades:id')
                ->orderBy('nombre_comercial')
                ->get()
                ->map(fn (Farmaco $f): array => [
                    'id' => $f->id,
                    'nombre' => $f->nombre_comercial,
                    'principio' => $f->principio_activo,
                    'concentracion' => $f->concentracion,
                    'unidades' => $f->unidades,
                    'enfermedades' => $f->enfermedades->pluck('id'),
                ]),
            'enfermedadesPaciente' => $paciente->enfermedades()->pluck('enfermedades.id'),
            'iniciales' => $indicado->propuesta($paciente)->map(fn ($t): array => [
                'farmaco_id' => $t->farmaco_id,
                'concentracion' => $t->concentracionVigente(),
                'forma_farmaceutica' => $t->forma_farmaceutica?->value,
                'nombre_comercial' => $t->nombre_comercial,
                'cantidad' => (float) $t->cantidad,
                'unidad' => $t->unidad,
                ...($t->pauta_propuesta ?? []),
            ]),
        ]);
    }

    public function update(TratamientoIndicadoRequest $request, Paciente $paciente, TratamientoIndicado $indicado): RedirectResponse
    {
        $indicado->guardar(
            $paciente,
            array_map('intval', $request->validated('enfermedades') ?? []),
            array_values($request->validated('tratamientos') ?? []),
        );

        return redirect()->route('clinico.pacientes.index')
            ->with('estado', __('Tratamiento de :codigo guardado. Lo verá al registrarse con su código.', ['codigo' => $paciente->codigo]))
            ->with('paciente_creado', $paciente->codigo);
    }
}
