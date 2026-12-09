<?php

namespace App\Http\Controllers\Paciente;

use App\Http\Controllers\Controller;
use App\Services\AdherenciaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Gráfico mensual de la app del paciente (vista completa).
 */
class AdherenciaController extends Controller
{
    public const MESES = 6;

    public function __invoke(Request $request, AdherenciaService $adherencia): View
    {
        $paciente = $request->user('paciente');
        $tratamientos = $paciente->tratamientos()->with('farmaco')->get();
        $ids = $tratamientos->pluck('id');

        $meses = collect(range(self::MESES - 1, 0))->map(function (int $hace) use ($adherencia, $ids): array {
            $desde = now()->startOfMonth()->subMonthsNoOverflow($hace);
            $hasta = $hace === 0 ? now() : $desde->copy()->endOfMonth();
            $resumen = collect($adherencia->porTratamiento($ids, $desde, $hasta));
            $total = $resumen->sum('total');

            return [
                'etiqueta' => $desde->translatedFormat('M'),
                'porcentaje' => $total > 0 ? (int) round($resumen->sum('tomadas') / $total * 100) : null,
            ];
        });

        $esteMes = $adherencia->porTratamiento($ids, now()->startOfMonth(), now());

        return view('paciente.adherencia', [
            'meses' => $meses,
            // Sin "Seguimiento en la app", el paciente no ve el medicamento.
            'medicamentos' => $tratamientos->where('activo', true)->where('seguimiento_app', true)->map(fn ($t) => ['tratamiento' => $t, ...$esteMes[$t->id]]),
        ]);
    }
}
