<?php

namespace App\Http\Controllers\Paciente;

use App\Http\Controllers\Controller;
use App\Http\Requests\Paciente\SuplementoRequest;
use App\Models\Suplemento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Suplementos que toma el paciente (pestaña Tratamiento).
 */
class SuplementoController extends Controller
{
    public function store(SuplementoRequest $request): RedirectResponse
    {
        $request->user('paciente')->suplementos()->create($request->validated());

        return redirect()->route('paciente.tratamiento', $this->medicamentoAbierto($request))->with('estado', __('Suplemento añadido.'));
    }

    public function destroy(Request $request, Suplemento $suplemento): RedirectResponse
    {
        abort_unless($suplemento->paciente_id === $request->user('paciente')->id, 404);

        $suplemento->delete();

        return redirect()->route('paciente.tratamiento', $this->medicamentoAbierto($request))->with('estado', __('Suplemento quitado.'));
    }

    /**
     * Para volver al medicamento que el paciente estaba viendo.
     *
     * @return array<string, int>
     */
    private function medicamentoAbierto(Request $request): array
    {
        return $request->filled('t') ? ['t' => $request->integer('t')] : [];
    }
}
