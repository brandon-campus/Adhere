<?php

namespace App\Http\Controllers\Clinico;

use App\Enums\EstadoPaciente;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clinico\EditarTratamientoRequest;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Tratamiento;
use App\Services\EdicionTratamientoClinico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * "Editar tratamiento" de un paciente ya registrado (pedido de la clienta, 27/11). Solo su profesional
 * (PacientePolicy::update). Para un paciente pendiente de registro se usa el tratamiento indicado.
 */
class TratamientoPacienteController extends Controller
{
    public function edit(Paciente $paciente, EdicionTratamientoClinico $edicion): View|RedirectResponse
    {
        Gate::authorize('update', $paciente);

        if ($paciente->estado === EstadoPaciente::Pendiente) {
            return redirect()->route('clinico.pacientes.tratamiento.edit', $paciente);
        }

        abort_unless($paciente->estado === EstadoPaciente::Activo, 403, __('El paciente está desactivado.'));

        return view('clinico.pacientes.editar-tratamiento', [
            'paciente' => $paciente,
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
            'iniciales' => $edicion->enCurso($paciente)->map(function (Tratamiento $t): array {
                $pauta = $t->pautaVigente->setRelation('tratamiento', $t);

                return [
                    'tratamiento_id' => $t->id,
                    'farmaco_id' => $t->farmaco_id,
                    'nombre' => $t->farmaco->nombre_comercial,
                    'concentracion' => $t->concentracionVigente(),
                    'forma_farmaceutica' => $t->forma_farmaceutica?->value,
                    'nombre_comercial' => $t->nombre_comercial,
                    'unidad' => $t->unidad,
                    'a_demanda' => $pauta->a_demanda,
                    'momentos' => $pauta->cantidadesPorMomento(),
                    'dias' => $pauta->dias,
                    'duracion_unidad' => $pauta->duracion_unidad ?? 'indefinido',
                    'duracion_valor' => $pauta->duracion_valor,
                ];
            })->values(),
        ]);
    }

    public function update(EditarTratamientoRequest $request, Paciente $paciente, EdicionTratamientoClinico $edicion): RedirectResponse
    {
        $cambios = $edicion->guardar($paciente, $request->user(), array_values($request->validated('tratamientos') ?? []), $request->ip());

        $mensaje = array_filter($cambios) === []
            ? __('No había cambios en el tratamiento de :codigo.', ['codigo' => $paciente->codigo])
            : __('Tratamiento de :codigo actualizado. El paciente verá los cambios en su app.', ['codigo' => $paciente->codigo]);

        return redirect()->route('clinico.pacientes.show', $paciente)->with('estado', $mensaje);
    }
}
