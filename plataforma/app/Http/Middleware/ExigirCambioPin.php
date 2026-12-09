<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Obliga al paciente a elegir un PIN nuevo tras entrar con el PIN temporal que le dio su profesional.
 */
class ExigirCambioPin
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user('paciente')?->debe_cambiar_pin && ! $request->routeIs('paciente.pin.*', 'paciente.logout')) {
            return redirect()->route('paciente.pin.edit');
        }

        return $next($request);
    }
}
