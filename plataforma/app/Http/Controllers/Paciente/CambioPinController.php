<?php

namespace App\Http\Controllers\Paciente;

use App\Http\Controllers\Controller;
use App\Http\Requests\Paciente\CambioPinRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Elegir un PIN nuevo tras entrar con el PIN temporal.
 */
class CambioPinController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        if (! $request->user('paciente')->debe_cambiar_pin) {
            return redirect()->route('paciente.inicio');
        }

        return view('paciente.onboarding.cambiar-pin');
    }

    public function update(CambioPinRequest $request): RedirectResponse
    {
        $request->user('paciente')->forceFill([
            'pin_hash' => $request->validated('pin'),
            'debe_cambiar_pin' => false,
        ])->save();

        return redirect()->route('paciente.inicio')->with('estado', __('PIN actualizado.'));
    }
}
