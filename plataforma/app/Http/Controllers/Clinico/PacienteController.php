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
use App\Services\EdicionTratamientoClinico;
use App\Services\InformeAsistente;
use App\Services\RestablecimientoPin;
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
    public function show(Request $request, Paciente $paciente, ResumenClinico $resumen, Ajustes $ajustes, InformeAsistente $informe): View
    {
        Gate::authorize('view', $paciente);

        $periodos = config('adhere.asistente.periodos_informe');
        $periodo = in_array($request->integer('periodo'), $periodos, true) ? $request->integer('periodo') : config('adhere.asistente.periodo_informe');
        $ficha = $resumen->ficha($paciente);

        AuditoriaAcceso::query()->create([
            'user_id' => $request->user()->id,
            'paciente_id' => $paciente->id,
            'accion' => 'ver_ficha',
            'ip' => $request->ip(),
        ]);

        return view('clinico.pacientes.show', [
            'paciente' => $paciente,
            ...$ficha,
            'informe' => $informe->generar($paciente, $periodo, $ficha['medicamentos']),
            'periodos' => $periodos,
            'periodoAdherencia' => $ajustes->entero('periodo_adherencia_dias'),
            'ultimoCambioTratamiento' => AuditoriaAcceso::query()
                ->where('paciente_id', $paciente->id)
                ->where('accion', EdicionTratamientoClinico::ACCION_AUDITORIA)
                ->with('usuario:id,name')
                ->latest('id')
                ->first(),
            'intervenciones' => $paciente->intervenciones()->deProfesional()->with('autor:id,name')->latest('fecha')->latest('id')->get(),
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
     * Restablece el PIN de un paciente que lo olvidó. El PIN temporal se muestra una sola vez.
     */
    public function restablecerPin(Request $request, Paciente $paciente, RestablecimientoPin $restablecimiento): RedirectResponse
    {
        Gate::authorize('update', $paciente);
        abort_unless($paciente->estado === EstadoPaciente::Activo, 404);

        $pin = $restablecimiento->restablecer($paciente, $request->user(), $request->ip());

        return redirect()->route('clinico.pacientes.show', $paciente)->with('pinTemporal', $pin);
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

        // Tras el alta se ofrecen "Imprimir" y "Compartir" para entregar el código.
        if ($request->validated('carga') === 'medico') {
            return redirect()->route('clinico.pacientes.tratamiento.edit', $paciente)->with('estado', $mensaje)->with('paciente_creado', $paciente->codigo);
        }

        return redirect()->route('clinico.pacientes.index')->with('estado', $mensaje)->with('paciente_creado', $paciente->codigo);
    }
}
