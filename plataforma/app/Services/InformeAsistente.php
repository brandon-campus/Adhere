<?php

namespace App\Services;

use App\Models\BarreraDetectada;
use App\Models\Intervencion;
use App\Models\Paciente;
use App\Models\Tratamiento;
use Illuminate\Support\Collection;

/**
 * Informe del asistente para la ficha del paciente (panel clínico).
 * Usa solo la clasificación guardada (barreras detectadas, intervenciones de Adhere):
 * nunca lee la frase del paciente ni la conversación.
 */
class InformeAsistente
{
    /**
     * @param  Collection<int, array{tratamiento: Tratamiento}&array<string, mixed>>  $medicamentos  Filas de ResumenClinico::ficha() (con su semáforo).
     * @return array{
     *     filas: Collection<int, array{tratamiento: Tratamiento|null, medicamento: array<string, mixed>|null, barreras: Collection<int, array{subbarrera: string, dimension: string, veces: int}>}>,
     *     intervenciones: Collection<int, Intervencion>,
     *     sugerencias: Collection<int, array{medicamento: string|null, subbarrera: string, veces: int, recomendacion: string|null}>,
     *     dias: int,
     *     sugerencia_min_veces: int,
     *     sugerencia_dias: int,
     * }
     */
    public function generar(Paciente $paciente, int $dias, Collection $medicamentos): array
    {
        $desde = now()->subDays($dias);

        $detecciones = $paciente->barrerasDetectadas()
            ->where('created_at', '>=', $desde)
            ->with('tratamiento.farmaco')
            ->latest()
            ->latest('id')
            ->get();

        // Cuentan todas las detecciones (el médico ya no las confirma ni las descarta).
        $filas = $medicamentos->map(fn (array $m): array => [
            'tratamiento' => $m['tratamiento'],
            'medicamento' => $m,
            'barreras' => $this->agrupar($detecciones->where('tratamiento_id', $m['tratamiento']->id)),
        ]);

        $sinMedicamento = $detecciones->filter(fn (BarreraDetectada $b): bool => $b->tratamiento_id === null
            || ! $medicamentos->contains(fn (array $m): bool => $m['tratamiento']->id === $b->tratamiento_id));

        if ($sinMedicamento->isNotEmpty()) {
            $filas->push(['tratamiento' => null, 'medicamento' => null, 'barreras' => $this->agrupar($sinMedicamento)]);
        }

        return [
            'filas' => $filas->values(),
            'intervenciones' => $paciente->intervenciones()
                ->deAsistente()
                ->where('created_at', '>=', $desde)
                ->with('tratamiento.farmaco')
                ->latest('fecha')
                ->latest('id')
                ->get(),
            'sugerencias' => $this->sugerencias($paciente),
            'dias' => $dias,
            'sugerencia_min_veces' => (int) config('adhere.asistente.sugerencia_min_veces'),
            'sugerencia_dias' => (int) config('adhere.asistente.sugerencia_dias'),
        ];
    }

    /**
     * Sugerencias: la misma subbarrera (y medicamento, si lo hay) detectada N o más veces en los últimos D días,
     * contando todas las detecciones. Texto: la recomendación más reciente de esa barrera. [A CONFIRMAR N y D]
     *
     * @return Collection<int, array{medicamento: string|null, subbarrera: string, veces: int, recomendacion: string|null}>
     */
    public function sugerencias(Paciente $paciente): Collection
    {
        $minimo = max(1, (int) config('adhere.asistente.sugerencia_min_veces'));

        return $paciente->barrerasDetectadas()
            ->where('created_at', '>=', now()->subDays((int) config('adhere.asistente.sugerencia_dias')))
            ->with('tratamiento.farmaco')
            ->latest()
            ->latest('id')
            ->get()
            ->groupBy(fn (BarreraDetectada $b): string => ($b->tratamiento_id ?? 'sin').'|'.AsistentePaciente::normalizar($b->subbarrera))
            ->filter(fn (Collection $grupo): bool => $grupo->count() >= $minimo)
            ->map(fn (Collection $grupo): array => [
                'medicamento' => $grupo->first()->tratamiento?->farmaco?->nombre_comercial,
                'subbarrera' => $grupo->first()->subbarrera,
                'veces' => $grupo->count(),
                // El grupo va del más reciente al más antiguo.
                'recomendacion' => $grupo->first(fn (BarreraDetectada $b): bool => filled($b->recomendacion))?->recomendacion,
            ])
            ->sortByDesc('veces')
            ->values();
    }

    /**
     * Subbarreras agrupadas (sin mayúsculas ni acentos) con su dimensión y número de veces.
     *
     * @param  Collection<int, BarreraDetectada>  $barreras
     * @return Collection<int, array{subbarrera: string, dimension: string, veces: int}>
     */
    private function agrupar(Collection $barreras): Collection
    {
        return $barreras
            ->groupBy(fn (BarreraDetectada $b): string => AsistentePaciente::normalizar($b->subbarrera))
            ->map(fn (Collection $grupo): array => [
                'subbarrera' => $grupo->first()->subbarrera,
                'dimension' => $grupo->first()->dimension,
                'veces' => $grupo->count(),
            ])
            ->sortByDesc('veces')
            ->values();
    }
}
