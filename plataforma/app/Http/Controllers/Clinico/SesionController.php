<?php

namespace App\Http\Controllers\Clinico;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clinico\IniciarSesionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SesionController extends Controller
{
    public function create(): View
    {
        return view('clinico.auth.login');
    }

    public function store(IniciarSesionRequest $request): RedirectResponse
    {
        $request->autenticar();
        $request->session()->regenerate();

        if ($request->user()->esSuperadmin()) {
            return redirect()->intended('/admin');
        }

        return redirect()->intended(route('clinico.pacientes.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('clinico.login');
    }
}
