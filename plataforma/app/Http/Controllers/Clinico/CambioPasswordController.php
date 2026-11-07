<?php

namespace App\Http\Controllers\Clinico;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clinico\CambiarPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Cambio de la contraseña temporal en el primer acceso (PRD §5.10).
 */
class CambioPasswordController extends Controller
{
    public function edit(): View
    {
        return view('clinico.auth.cambiar-password');
    }

    public function update(CambiarPasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
            'debe_cambiar_password' => false,
        ]);

        return redirect()->route('clinico.pacientes.index')
            ->with('estado', __('Contraseña actualizada.'));
    }
}
