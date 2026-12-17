<?php

namespace App\Services;

use App\Enums\DimensionOms;
use App\Models\Barrera;
use App\Models\BarreraDetectada;
use App\Models\Intervencion;
use App\Models\Paciente;
use App\Models\Tratamiento;
use Illuminate\Support\Collection;

/**
 * Barreras, intervenciones y sugerencias para la ficha del paciente (panel clínico).
 * Usa solo la clasificación guardada: nunca lee la frase del paciente ni la conversación.
 */
class InformeAsistente
{
    public function __construct(private BarrerasPaciente $barreras) {}

    /**
     * @param  Collection<int, array{tratamiento: Tratamiento}&array<string, mixed>>  $medicamentos  Filas de ResumenClinico::ficha() (con su semáforo).
     * @param  Collection<int, array{tratamiento_id: int|null, barrera: Barrera|null, nombre: string, dimension: DimensionOms|null}>  $registros  BarrerasPaciente::registros()
     * @return array{
     *     filas: Collection<int, array{tratamiento: Tratamiento|null, medicamento: array<string, mixed>|null, barreras: Collection<int, array{nombre: string, dimension: DimensionOms|null, veces: int}>}>,
     *     intervenciones: Collection<int, Intervencion>,
     *     sugerencias: Collection<int, array{medicamento: string|null, subbarrera: string, veces: int, recomendacion: string|null}>,
     * }
     */
    public function generar(Paciente $paciente, Collection $medicamentos, Collection $registros): array
    {
        $filas = $medicamentos->map(fn (array $m): array => [
            'tratamiento' => $m['tratamiento'],
            'medicamento' => $m,
            'barreras' => $this->barreras->agrupar($registros->where('tratamiento_id', $m['tratamiento']->id)),
        ]);

        $activos = $medicamentos->map(fn (array $m): int => $m['tratamiento']->id);
        $sinMedicamento = $registros->whereNotIn('tratamiento_id', $activos);

        if ($sinMedicamento->isNotEmpty()) {
            $filas->push(['tratamiento' => null, 'medicamento' => null, 'barreras' => $this->barreras->agrupar($sinMedicamento)]);
        }

        return [
            'filas' => $filas->values(),
            'intervenciones' => $paciente->intervenciones()
                ->deAsistente()
                ->where('created_at', '>=', now()->subDays(BarrerasPaciente::DIAS))
                ->with('tratamiento.farmaco')
                ->latest('fecha')
                ->latest('id')
                ->get(),
            'sugerencias' => $this->sugerencias($paciente),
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
}
