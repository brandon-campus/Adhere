<?php

namespace App\Http\Controllers\Paciente;

use App\Enums\TipoDocumentoLegal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Paciente\AvisoLegalRequest;
use App\Models\AvisoLegal;
use App\Models\SolicitudEliminacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Aceptar una política de privacidad nueva cuando el paciente ya está registrado.
 */
class PrivacidadController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        $paciente = $request->user('paciente');
        $politica = AvisoLegal::vigente(TipoDocumentoLegal::Privacidad);

        if ($politica === null || $paciente->consentimientos()->where('aviso_legal_id', $politica->id)->exists()) {
            return redirect()->route('paciente.inicio');
        }

        return view('paciente.privacidad', [
            'politica' => $politica,
            'eliminacionSolicitada' => SolicitudEliminacion::query()
                ->where('paciente_id', $paciente->id)
                ->where('estado', 'pendiente')
                ->value('created_at'),
        ]);
    }

    public function update(AvisoLegalRequest $request): RedirectResponse
    {
        $request->user('paciente')->consentimientos()->firstOrCreate(
            ['aviso_legal_id' => $request->integer('politica_id')],
            ['aceptado_at' => now()],
        );

        return redirect()->route('paciente.inicio');
    }
}
