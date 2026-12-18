<?php

namespace App\Http\Controllers\Paciente;

use App\Enums\EstadoPaciente;
use App\Enums\TipoDocumentoLegal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Paciente\AvisoLegalRequest;
use App\Http\Requests\Paciente\ConfiguracionRequest;
use App\Http\Requests\Paciente\PerfilRequest;
use App\Models\AvisoLegal;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Tratamiento;
use App\Services\Ajustes;
use App\Services\AltaPaciente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Registro del paciente (PRD §5.1): bienvenida → aviso legal → perfil → configuración → instalar.
 * Los datos de cada paso se guardan en la sesión hasta "Finalizar registro".
 */
class OnboardingController extends Controller
{
    public function bienvenida(): View
    {
        return view('paciente.onboarding.bienvenida');
    }

    public function avisoLegal(): View
    {
        return view('paciente.onboarding.aviso-legal', [
            'aviso' => AvisoLegal::vigente(TipoDocumentoLegal::AvisoLegal),
            'politica' => AvisoLegal::vigente(TipoDocumentoLegal::Privacidad),
        ]);
    }

    public function aceptarAviso(AvisoLegalRequest $request): RedirectResponse
    {
        $request->session()->put('onboarding.consentimiento', [
            'aviso_legal_id' => $request->integer('politica_id'),
            'aceptado_at' => now()->toDateTimeString(),
        ]);

        return redirect()->route('paciente.registro.perfil');
    }

    public function perfil(Request $request, Ajustes $ajustes): View|RedirectResponse
    {
        if (! $request->session()->has('onboarding.consentimiento')) {
            return redirect()->route('paciente.aviso-legal');
        }

        return view('paciente.onboarding.perfil', [
            'enfermedades' => Enfermedad::query()->activas()->get(),
            'telefonoHabilitado' => (bool) $ajustes->get('telefono_habilitado'),
            'previo' => $request->session()->get('onboarding.perfil', []),
        ]);
    }

    public function guardarPerfil(PerfilRequest $request): RedirectResponse
    {
        $paciente = $request->paciente();

        $request->session()->put('onboarding.perfil', [
            'paciente_id' => $paciente->id,
            'codigo' => $paciente->codigo,
            'pin_hash' => Hash::make($request->validated('pin')),
            'telefono' => $request->validated('telefono'),
            'enfermedades' => $request->enfermedades(),
        ]);

        return redirect()->route('paciente.registro.configuracion');
    }

    public function configuracion(Request $request): View|RedirectResponse
    {
        $perfil = $request->session()->get('onboarding.perfil');

        if ($perfil === null) {
            return redirect()->route('paciente.registro.perfil');
        }

        $precarga = Tratamiento::query()
            ->where('paciente_id', $perfil['paciente_id'])
            ->whereDoesntHave('pautas')
            ->with('farmaco')
            ->orderBy('id')
            ->get(['farmaco_id', 'concentracion', 'cantidad', 'unidad', 'pauta_propuesta']);

        return view('paciente.onboarding.configuracion', [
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
            'precarga' => $precarga,
            'enfermedadesPaciente' => $perfil['enfermedades'],
        ]);
    }

    public function guardarConfiguracion(ConfiguracionRequest $request, AltaPaciente $alta): RedirectResponse
    {
        $perfil = $request->session()->get('onboarding.perfil');
        $consentimiento = $request->session()->get('onboarding.consentimiento');

        if ($perfil === null || $consentimiento === null) {
            return redirect()->route('paciente.aviso-legal');
        }

        $paciente = Paciente::query()->find($perfil['paciente_id']);

        if ($paciente?->estado !== EstadoPaciente::Pendiente) {
            $request->session()->forget('onboarding.perfil');

            return redirect()->route('paciente.registro.perfil')
                ->withErrors(['codigo' => __('Este código ya está en uso en otro móvil. Usa «Iniciar sesión» con tu PIN o pide un código nuevo.')]);
        }

        $alta->completar($paciente, [...$perfil, ...$consentimiento], $request->validated());
        $request->session()->forget('onboarding');

        return redirect()->route('paciente.instalar');
    }

    public function instalar(): View
    {
        return view('paciente.onboarding.instalar');
    }
}
