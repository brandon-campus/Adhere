<?php

namespace App\Http\Controllers\Clinico;

use App\Enums\EstadoPaciente;
use App\Enums\TipoAlerta;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clinico\CrearPacienteRequest;
use App\Http\Requests\Clinico\IntervencionRequest;
use App\Http\Requests\Clinico\NotaClinicaRequest;
use App\Models\AuditoriaAcceso;
use App\Models\Enfermedad;
use App\Models\Paciente;
use App\Services\Ajustes;
use App\Services\CodigosPaciente;
use App\Services\ResumenClinico;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PacienteController extends Controller
{
    public function index(Request $request, ResumenClinico $resumen): View
    {
        Gate::authorize('viewAny', Paciente::class);

        return view('clinico.pacientes.index', [
            'filas' => $resumen->listado($request->user()),
            'enfermedades' => Enfermedad::query()->activas()->get(),
        ]);
    }

    /**
     * Ficha del paciente. Cada acceso queda registrado en la auditoría (PRD §4.6).
     */
    public function show(Request $request, Paciente $paciente, ResumenClinico $resumen, Ajustes $ajustes): View
    {
        Gate::authorize('view', $paciente);

        AuditoriaAcceso::query()->create([
            'user_id' => $request->user()->id,
            'paciente_id' => $paciente->id,
            'accion' => 'ver_ficha',
            'ip' => $request->ip(),
        ]);

        return view('clinico.pacientes.show', [
            'paciente' => $paciente,
            ...$resumen->ficha($paciente),
            'intervenciones' => $paciente->intervenciones()->with('autor:id,name')->latest('fecha')->latest('id')->get(),
            'notas' => $paciente->notasClinicas()->with('autor:id,name')->latest()->get(),
            'umbralBuena' => $ajustes->entero('umbral_buena'),
            'umbralMejorable' => $ajustes->entero('umbral_mejorable'),
            'cambiosRegistro' => $paciente->alertas()->where('tipo', TipoAlerta::CambiosRegistro)->whereNull('revisada_at')->first(),
        ]);
    }

    public function guardarIntervencion(IntervencionRequest $request, Paciente $paciente): RedirectResponse
    {
        $paciente->intervenciones()->create([...$request->validated(), 'user_id' => $request->user()->id]);

        return redirect()->route('clinico.pacientes.show', $paciente)->with('estado', __('Intervención registrada.'));
    }

    public function guardarNota(NotaClinicaRequest $request, Paciente $paciente): RedirectResponse
    {
        $paciente->notasClinicas()->create([...$request->validated(), 'user_id' => $request->user()->id]);

        return redirect()->route('clinico.pacientes.show', $paciente)->with('estado', __('Nota guardada.'));
    }

    /**
     * "Check paciente" desde la lista: registra que el profesional revisó hoy al paciente
     * (queda como intervención, con una observación opcional) [A CONFIRMAR uso].
     */
    public function revisar(Request $request, Paciente $paciente): RedirectResponse
    {
        Gate::authorize('update', $paciente);

        $datos = $request->validate(['observacion' => ['nullable', 'string', 'max:1000']]);
        $texto = __('Revisión del paciente');

        $paciente->intervenciones()->create([
            'user_id' => $request->user()->id,
            'fecha' => today(),
            'texto' => filled($datos['observacion'] ?? null) ? $texto.': '.trim($datos['observacion']) : $texto,
        ]);

        return redirect()->route('clinico.pacientes.index')->with('estado', __(':codigo revisado.', ['codigo' => $paciente->codigo]));
    }

    /**
     * Código libre para el modal "Nuevo paciente" (botón de regenerar).
     */
    public function codigo(Request $request, CodigosPaciente $codigos): JsonResponse
    {
        Gate::authorize('create', Paciente::class);

        return response()->json(['codigo' => $codigos->sugerir($request->user()->centro)]);
    }

    /**
     * Alta de un paciente pendiente de vincular. Solo llega el código: el nombre real
     * lo guarda el navegador del profesional y nunca se envía (PRD §4.6).
     */
    public function store(CrearPacienteRequest $request): RedirectResponse
    {
        $paciente = Paciente::query()->create([
            'codigo' => $request->validated('codigo'),
            'centro_id' => $request->user()->centro_id,
            'medico_id' => $request->user()->id,
            'estado' => EstadoPaciente::Pendiente,
        ]);

        $mensaje = __('Paciente :codigo creado. Entrégale el código para que se registre en la app.', ['codigo' => $paciente->codigo]);

        if ($request->validated('carga') === 'medico') {
            return redirect()->route('clinico.pacientes.tratamiento.edit', $paciente)->with('estado', $mensaje);
        }

        return redirect()->route('clinico.pacientes.index')->with('estado', $mensaje);
    }
}
