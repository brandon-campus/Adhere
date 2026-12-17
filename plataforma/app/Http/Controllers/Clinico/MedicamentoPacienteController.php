<?php

namespace App\Http\Controllers\Clinico;

use App\Enums\EstadoPaciente;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clinico\MedicamentoPacienteRequest;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Tratamiento;
use App\Services\EdicionTratamientoClinico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Tabla de tratamiento de la ficha del paciente (panel clínico): añadir, modificar o eliminar un medicamento
 * y encender o apagar su "Seguimiento en la app". Solo su profesional y con el paciente activo.
 */
class MedicamentoPacienteController extends Controller
{
    public function create(Paciente $paciente): View
    {
        $this->autorizar($paciente);

        return view('clinico.pacientes.medicamento', [
            'paciente' => $paciente,
            'tratamiento' => null,
            'farmacos' => $this->farmacos(),
            'enfermedadesPaciente' => $paciente->enfermedades()->pluck('enfermedades.id'),
            'iniciales' => [],
        ]);
    }

    public function store(MedicamentoPacienteRequest $request, Paciente $paciente, EdicionTratamientoClinico $edicion): RedirectResponse
    {
        $nuevo = $edicion->anadir($paciente, $request->user(), $request->fila(), $request->ip());

        return redirect()->route('clinico.pacientes.show', $paciente)
            ->with('estado', __(':medicamento añadido. El paciente elegirá la hora en su app.', ['medicamento' => $nuevo->farmaco->nombre_comercial]));
    }

    public function edit(Paciente $paciente, Tratamiento $tratamiento): View
    {
        $this->autorizar($paciente);
        abort_unless($tratamiento->activo && $tratamiento->pautaVigente !== null, 404);

        $pauta = $tratamiento->pautaVigente->setRelation('tratamiento', $tratamiento);

        return view('clinico.pacientes.medicamento', [
            'paciente' => $paciente,
            'tratamiento' => $tratamiento,
            'farmacos' => $this->farmacos(),
            'enfermedadesPaciente' => $paciente->enfermedades()->pluck('enfermedades.id'),
            'iniciales' => [[
                'tratamiento_id' => $tratamiento->id,
                'farmaco_id' => $tratamiento->farmaco_id,
                'nombre' => $tratamiento->farmaco->nombre_comercial,
                'concentracion' => $tratamiento->concentracionVigente(),
                'forma_farmaceutica' => $tratamiento->forma_farmaceutica?->value,
                'nombre_comercial' => $tratamiento->nombre_comercial,
                'unidad' => $tratamiento->unidad,
                'a_demanda' => $pauta->a_demanda,
                'momentos' => $pauta->cantidadesPorMomento(),
                'dias' => $pauta->dias,
                'duracion_unidad' => $pauta->duracion_unidad ?? 'indefinido',
                'duracion_valor' => $pauta->duracion_valor,
            ]],
        ]);
    }

    public function update(MedicamentoPacienteRequest $request, Paciente $paciente, Tratamiento $tratamiento, EdicionTratamientoClinico $edicion): RedirectResponse
    {
        abort_unless($tratamiento->activo, 404);
        $cambio = $edicion->modificar($tratamiento, $request->user(), $request->fila(), $request->ip());
        $seguimiento = $request->validated('seguimiento_app');

        if ($seguimiento !== null && (bool) $seguimiento !== $tratamiento->seguimiento_app) {
            $edicion->cambiarSeguimiento($tratamiento, $request->user(), (bool) $seguimiento, $request->ip());
            $cambio = true;
        }

        return redirect()->route('clinico.pacientes.show', $paciente)->with('estado', $cambio
            ? __(':medicamento actualizado. El paciente verá los cambios en su app.', ['medicamento' => $tratamiento->farmaco->nombre_comercial])
            : __('No había cambios en :medicamento.', ['medicamento' => $tratamiento->farmaco->nombre_comercial]));
    }

    /**
     * "Eliminar": suspende el medicamento sin borrar su historial.
     */
    public function destroy(Request $request, Paciente $paciente, Tratamiento $tratamiento, EdicionTratamientoClinico $edicion): RedirectResponse
    {
        $this->autorizar($paciente);
        abort_unless($tratamiento->activo, 404);

        $edicion->suspender($tratamiento, $request->user(), $request->ip());

        return redirect()->route('clinico.pacientes.show', $paciente)
            ->with('estado', __(':medicamento eliminado del tratamiento. Su historial se conserva.', ['medicamento' => $tratamiento->farmaco->nombre_comercial]));
    }

    /**
     * Interruptor "Seguimiento en la app".
     */
    public function seguimiento(Request $request, Paciente $paciente, Tratamiento $tratamiento, EdicionTratamientoClinico $edicion): RedirectResponse
    {
        $this->autorizar($paciente);
        abort_unless($tratamiento->activo, 404);
        $datos = $request->validate(['seguimiento_app' => ['required', 'boolean']]);

        $edicion->cambiarSeguimiento($tratamiento, $request->user(), (bool) $datos['seguimiento_app'], $request->ip());

        return redirect()->route('clinico.pacientes.show', $paciente)->with('estado', $datos['seguimiento_app']
            ? __('Seguimiento en la app activado para :medicamento.', ['medicamento' => $tratamiento->farmaco->nombre_comercial])
            : __('Seguimiento en la app desactivado para :medicamento: el paciente ya no lo verá en su app.', ['medicamento' => $tratamiento->farmaco->nombre_comercial]));
    }

    private function autorizar(Paciente $paciente): void
    {
        Gate::authorize('update', $paciente);
        abort_unless($paciente->estado === EstadoPaciente::Activo, 403, __('El paciente no está activo.'));
    }

    /**
     * Biblioteca de fármacos para el buscador del formulario.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function farmacos(): Collection
    {
        return Farmaco::query()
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
            ]);
    }
}
