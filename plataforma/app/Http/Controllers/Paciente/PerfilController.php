<?php

namespace App\Http\Controllers\Paciente;

use App\Enums\TipoDocumentoLegal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Paciente\AjustesRequest;
use App\Http\Requests\Paciente\DatosPerfilRequest;
use App\Http\Requests\Paciente\NuevoTratamientoRequest;
use App\Models\AvisoLegal;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use App\Models\SolicitudEliminacion;
use App\Models\Tratamiento;
use App\Services\Ajustes;
use App\Services\PlanTratamientos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pestaña Mi perfil (PRD §5.6): datos, ajustes, privacidad y ayuda.
 */
class PerfilController extends Controller
{
    public function show(Request $request, Ajustes $ajustes): View
    {
        $paciente = $request->user('paciente')->load([
            'enfermedades',
            'tratamientos' => fn ($q) => $q->enSeguimiento()->with(['farmaco', 'pautaVigente']),
            'consentimientos' => fn ($q) => $q->latest('aceptado_at')->with('avisoLegal'),
        ]);

        return view('paciente.perfil', [
            'paciente' => $paciente,
            'consentimiento' => $paciente->consentimientos->first(),
            'avisoLegal' => AvisoLegal::vigente(TipoDocumentoLegal::AvisoLegal),
            'enfermedades' => Enfermedad::query()->activas()->get(),
            'farmacosDisponibles' => Farmaco::query()
                ->where('activo', true)
                ->where('pendiente_revision', false)
                ->whereNotIn('id', $paciente->tratamientos->pluck('farmaco_id'))
                ->orderBy('nombre_comercial')
                ->get(['id', 'nombre_comercial', 'concentracion']),
            'eliminacionSolicitada' => SolicitudEliminacion::query()->where('paciente_id', $paciente->id)->where('estado', 'pendiente')->value('created_at'),
            'emailSoporte' => $ajustes->get('email_soporte'),
            'videoTutorial' => $ajustes->get('video_tutorial_url'),
        ]);
    }

    public function datos(DatosPerfilRequest $request): RedirectResponse
    {
        $request->user('paciente')->enfermedades()->sync($request->validated('enfermedades'));

        return redirect()->route('paciente.perfil')->with('estado', __('Datos guardados.'));
    }

    public function ajustes(AjustesRequest $request): RedirectResponse
    {
        $request->user('paciente')->update($request->validated());

        return redirect()->route('paciente.perfil')->with('estado', __('Ajustes guardados.'));
    }

    public function anadirTratamiento(NuevoTratamientoRequest $request, PlanTratamientos $plan): RedirectResponse
    {
        $farmaco = Farmaco::query()->findOrFail($request->validated('farmaco_id'));

        $tratamiento = $plan->crear($request->user('paciente'), [
            'farmaco_id' => $farmaco->id,
            'cantidad' => 1,
            'unidad' => $farmaco->unidades[0] ?? 'comprimido',
            'horas' => ['08:00'],
            'dias' => [1, 2, 3, 4, 5, 6, 7],
            'duracion_unidad' => 'indefinido',
        ]);

        return redirect()->route('paciente.tratamiento', ['t' => $tratamiento->id])
            ->with('estado', __('Ajusta las horas de :medicamento en «Modificar horario de las tomas».', ['medicamento' => $farmaco->nombre_comercial]));
    }

    public function retirarTratamiento(Request $request, Tratamiento $tratamiento, PlanTratamientos $plan): RedirectResponse
    {
        $paciente = $request->user('paciente');
        abort_unless($tratamiento->paciente_id === $paciente->id, 404);

        if ($tratamiento->indicadoPorProfesional()) {
            return redirect()->route('paciente.perfil')->with('aviso', __('Lo indicó tu médico: consúltalo con tu profesional sanitario.'));
        }

        if ($paciente->tratamientos()->where('activo', true)->count() <= 1) {
            return redirect()->route('paciente.perfil')->with('aviso', __('Debes tener al menos un medicamento.'));
        }

        $plan->retirar($tratamiento);

        return redirect()->route('paciente.perfil')->with('estado', __('Medicamento quitado.'));
    }

    /**
     * Solicitud de eliminación de datos: la procesa el superadministrador (PRD §5.6).
     */
    public function solicitarEliminacion(Request $request): RedirectResponse
    {
        $paciente = $request->user('paciente');

        SolicitudEliminacion::query()->firstOrCreate(
            ['paciente_id' => $paciente->id, 'estado' => 'pendiente'],
            ['codigo_paciente' => $paciente->codigo],
        );

        return redirect()->route('paciente.perfil')->with('estado', __('Solicitud enviada.'));
    }
}
