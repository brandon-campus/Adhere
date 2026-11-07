<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cierra la sesión del personal bloqueado o dado de baja aunque tuviera una sesión abierta.
 */
class AsegurarProfesionalActivo
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario === null || ! $usuario->estaBloqueado()) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('clinico.login')
            ->withErrors(['email' => __('Tu cuenta está bloqueada. Contacta con el equipo de Adhere.')]);
    }
}
