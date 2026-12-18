<?php

namespace App\Http\Controllers\Clinico;

use App\Enums\EstadoPaciente;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clinico\TratamientoIndicadoRequest;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Tratamiento;
use App\Services\TratamientoIndicado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
            'iniciales' => $this->iniciales($paciente, $indicado),
        ]);
    }

    /**
     * Tras guardar: credenciales para entregar al paciente y resumen de lo indicado.
     */
    public function anadido(Request $request, Paciente $paciente, TratamientoIndicado $indicado): View|RedirectResponse
    {
        Gate::authorize('update', $paciente);

        if ($paciente->estado !== EstadoPaciente::Pendiente) {
            return redirect()->route('clinico.pacientes.show', $paciente);
        }

        return view('clinico.pacientes.anadido', [
            'paciente' => $paciente,
            'actualizado' => (bool) $request->session()->get('tratamiento_actualizado'),
            'enfermedades' => Enfermedad::query()->pluck('nombre', 'id'),
            'enfermedadesPaciente' => $paciente->enfermedades()->pluck('enfermedades.id'),
            'iniciales' => $this->iniciales($paciente, $indicado),
        ]);
    }

    public function update(TratamientoIndicadoRequest $request, Paciente $paciente, TratamientoIndicado $indicado): RedirectResponse
    {
        $yaIndicado = $indicado->propuesta($paciente)->isNotEmpty();

        $indicado->guardar(
            $paciente,
            array_map('intval', $request->validated('enfermedades') ?? []),
            array_values($request->validated('tratamientos') ?? []),
        );

        return redirect()->route('clinico.pacientes.anadido', $paciente)->with('tratamiento_actualizado', $yaIndicado);
    }

    /**
     * Medicación indicada, en el formato del editor. Una precarga sin pauta (hecha desde administración) no se incluye:
     * el editor le pondría una pauta que nadie indicó.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function iniciales(Paciente $paciente, TratamientoIndicado $indicado): Collection
    {
        return $indicado->propuesta($paciente)
            ->filter(fn (Tratamiento $t): bool => $t->pauta_propuesta !== null)
            ->values()
            ->map(fn (Tratamiento $t): array => [
                'farmaco_id' => $t->farmaco_id,
                'nombre' => $t->farmaco->nombre_comercial,
                'concentracion' => $t->concentracionVigente(),
                'forma_farmaceutica' => $t->forma_farmaceutica?->value,
                'nombre_comercial' => $t->nombre_comercial,
                'cantidad' => (float) $t->cantidad,
                'unidad' => $t->unidad,
                ...$t->pauta_propuesta,
            ])
            ->toBase();
    }
}
