<?php

namespace App\Http\Middleware;

use App\Enums\TipoDocumentoLegal;
use App\Models\AvisoLegal;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si se publicó una política de privacidad que el paciente aún no aceptó, se la muestra antes de seguir.
 * Sin aceptarla puede cerrar sesión o pedir que se eliminen sus datos.
 */
class ExigirPoliticaVigente
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $paciente = $request->user('paciente');

        if ($paciente === null || $request->routeIs('paciente.privacidad.*', 'paciente.pin.*', 'paciente.logout', 'paciente.perfil.eliminacion', 'paciente.push.*')) {
            return $next($request);
        }

        $politica = AvisoLegal::vigente(TipoDocumentoLegal::Privacidad);

        if ($politica === null || $paciente->consentimientos()->where('aviso_legal_id', $politica->id)->exists()) {
            return $next($request);
        }

        abort_if($request->expectsJson(), 409, __('Antes de seguir, acepta la nueva política de privacidad.'));

        return redirect()->route('paciente.privacidad.edit');
    }
}
