<?php

namespace App\Services;

use App\Enums\DimensionOms;
use App\Enums\EstadoToma;
use App\Models\Toma;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Indicadores agregados para el escritorio de administración. Misma fórmula de
 * adherencia que AdherenciaService (tomadas ÷ resueltas), pero sobre todos los pacientes.
 */
class MetricasAdministracion
{
    /**
     * Adherencia global en un periodo.
     *
     * @return array{tomadas: int, total: int, porcentaje: int|null}
     */
    public function adherenciaGlobal(CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $fila = $this->tomasResueltas($desde, $hasta)
            ->selectRaw('SUM(tomas.estado = ?) AS tomadas, COUNT(*) AS total', [EstadoToma::Tomada->value])
            ->first();

        return $this->resultado((int) $fila->tomadas, (int) $fila->total);
    }

    /**
     * Adherencia global de las últimas N semanas (lunes a domingo), de la más antigua a la actual.
     *
     * @return list<array{semana: CarbonImmutable, porcentaje: int|null}>
     */
    public function adherenciaSemanal(int $semanas = 12, ?CarbonInterface $ahora = null): array
    {
        $ahora = CarbonImmutable::instance($ahora ?? now());
        $inicio = $ahora->startOfWeek()->subWeeks($semanas - 1);

        $filas = $this->tomasResueltas($inicio, $ahora)
            ->selectRaw('YEARWEEK(tomas.programada_para, 3) AS semana, SUM(tomas.estado = ?) AS tomadas, COUNT(*) AS total', [EstadoToma::Tomada->value])
            ->groupBy('semana')
            ->get()
            ->keyBy('semana');

        return collect(range(0, $semanas - 1))->map(function (int $i) use ($inicio, $filas): array {
            $semana = $inicio->addWeeks($i);
            $fila = $filas[$semana->isoFormat('GGGGWW')] ?? null;

            return [
                'semana' => $semana,
                'porcentaje' => $this->resultado((int) ($fila->tomadas ?? 0), (int) ($fila->total ?? 0))['porcentaje'],
            ];
        })->all();
    }

    /**
     * Adherencia por centro en un periodo.
     *
     * @return array<int, int|null> centro_id => porcentaje
     */
    public function adherenciaPorCentro(CarbonInterface $desde, CarbonInterface $hasta): array
    {
        return $this->tomasResueltas($desde, $hasta)
            ->join('pacientes', 'pacientes.id', '=', 'tratamientos.paciente_id')
            ->selectRaw('pacientes.centro_id, SUM(tomas.estado = ?) AS tomadas, COUNT(*) AS total', [EstadoToma::Tomada->value])
            ->groupBy('pacientes.centro_id')
            ->get()
            ->mapWithKeys(fn ($fila): array => [(int) $fila->centro_id => $this->resultado((int) $fila->tomadas, (int) $fila->total)['porcentaje']])
            ->all();
    }

    /**
     * Barreras reportadas por dimensión OMS ("otro" = texto libre sin barrera del catálogo).
     *
     * @return array<string, int> dimensión => número de reportes
     */
    public function barrerasPorDimension(CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $conteo = DB::table('toma_barrera')
            ->leftJoin('barreras', 'barreras.id', '=', 'toma_barrera.barrera_id')
            ->whereBetween('toma_barrera.created_at', [$desde, $hasta])
            ->selectRaw("COALESCE(barreras.dimension_oms, 'otro') AS dimension, COUNT(*) AS total")
            ->groupBy('dimension')
            ->pluck('total', 'dimension');

        $dimensiones = collect(DimensionOms::cases())->map->value->push('otro');

        return $dimensiones->mapWithKeys(fn (string $dimension): array => [$dimension => (int) ($conteo[$dimension] ?? 0)])->all();
    }

    /**
     * Tomas programadas para hoy, por estado.
     *
     * @return array<string, int> estado => número
     */
    public function tomasDeHoy(?CarbonInterface $ahora = null): array
    {
        $hoy = CarbonImmutable::instance($ahora ?? now());

        $conteo = Toma::query()
            // Solo las programadas: las tomas a demanda y las extra no forman parte del plan del día.
            ->where('a_demanda', false)
            ->where('extra', false)
            ->whereBetween('programada_para', [$hoy->startOfDay(), $hoy->endOfDay()])
            ->selectRaw('estado, COUNT(*) AS total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        return collect(EstadoToma::cases())->mapWithKeys(fn (EstadoToma $estado): array => [$estado->value => (int) ($conteo[$estado->value] ?? 0)])->all();
    }

    /**
     * Tomas ya resueltas (tomada, no tomada o sin registro) de tratamientos de pacientes no eliminados.
     *
     * @return Builder<Toma>
     */
    private function tomasResueltas(CarbonInterface $desde, CarbonInterface $hasta): Builder
    {
        return Toma::query()
            ->join('tratamientos', 'tratamientos.id', '=', 'tomas.tratamiento_id')
            ->where('tomas.a_demanda', false)
            ->where('tomas.extra', false)
            ->where('tratamientos.seguimiento_app', true)
            ->whereBetween('tomas.programada_para', [$desde, $hasta])
            ->whereIn('tomas.estado', [EstadoToma::Tomada, EstadoToma::NoTomada, EstadoToma::SinRegistro]);
    }

    /**
     * @return array{tomadas: int, total: int, porcentaje: int|null}
     */
    private function resultado(int $tomadas, int $total): array
    {
        return [
            'tomadas' => $tomadas,
            'total' => $total,
            'porcentaje' => $total > 0 ? (int) round($tomadas / $total * 100) : null,
        ];
    }
}
