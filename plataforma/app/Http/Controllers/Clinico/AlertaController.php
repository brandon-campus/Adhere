<?php

namespace App\Http\Controllers\Clinico;

use App\Enums\TipoAlerta;
use App\Http\Controllers\Controller;
use App\Models\Alerta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Alertas críticas de los pacientes del profesional (PRD §5.9).
 * Sin enlace en el panel ni generación automática por el momento (pedido de la clienta, diciembre 2026);
 * "Marcar revisada" se usa en la ficha para los cambios al registrarse.
 */
class AlertaController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'tipo' => ['nullable', Rule::enum(TipoAlerta::class)],
            'revisadas' => ['nullable', 'boolean'],
        ]);
        $verRevisadas = (bool) ($filtros['revisadas'] ?? false);

        $alertas = Alerta::query()
            ->whereHas('paciente', fn (Builder $q): Builder => $q->visiblesPara($request->user()))
            ->when($filtros['tipo'] ?? null, fn (Builder $q, string $tipo): Builder => $q->where('tipo', $tipo))
            ->when(! $verRevisadas, fn (Builder $q): Builder => $q->whereNull('revisada_at'))
            ->with(['paciente:id,codigo', 'revisor:id,name'])
            ->orderByRaw('revisada_at IS NOT NULL')
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        return view('clinico.alertas.index', [
            'alertas' => $alertas,
            'tipo' => $filtros['tipo'] ?? '',
            'verRevisadas' => $verRevisadas,
        ]);
    }

    public function revisar(Request $request, Alerta $alerta): RedirectResponse
    {
        Gate::authorize('update', $alerta->paciente);

        $alerta->update(['revisada_at' => now(), 'revisada_por' => $request->user()->id]);

        return back()->with('estado', __('Alerta de :codigo marcada como revisada.', ['codigo' => $alerta->paciente->codigo]));
    }
}
