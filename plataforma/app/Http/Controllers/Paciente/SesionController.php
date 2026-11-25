<?php

namespace App\Http\Controllers\Paciente;

use App\Http\Controllers\Controller;
use App\Http\Requests\Paciente\RecuperarCuentaRequest;
use App\Services\DispositivoPaciente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Iniciar sesión en otro dispositivo (código + PIN) y cerrar sesión.
 */
class SesionController extends Controller
{
    public function create(): View
    {
        return view('paciente.onboarding.iniciar-sesion');
    }

    public function store(RecuperarCuentaRequest $request, DispositivoPaciente $dispositivo): RedirectResponse
    {
        $paciente = $request->pacienteAutenticado();

        $request->session()->regenerate();
        $dispositivo->vincular($paciente);

        return redirect()->route('paciente.inicio');
    }

    public function destroy(Request $request, DispositivoPaciente $dispositivo): RedirectResponse
    {
        // Cerrar sesión a propósito: este móvil deja de recibir avisos.
        $request->user('paciente')->pushSubscriptions()->delete();
        $dispositivo->olvidar();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('paciente.bienvenida');
    }
}
