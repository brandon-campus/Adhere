<?php

namespace App\Services;

use App\Enums\EstadoToma;
use App\Enums\NivelAdherencia;
use App\Models\Toma;
use App\Models\Tratamiento;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Adherencia = tomas registradas como "tomada" ÷ tomas programadas ya resueltas
 * en el periodo (PRD §5.9). Las pendientes todavía no vencidas no cuentan.
 */
class AdherenciaService
{
    public function __construct(private Ajustes $ajustes) {}

    /**
     * Periodo por defecto: los últimos N días hasta ahora.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function periodoActual(?CarbonInterface $ahora = null): array
    {
        $hasta = CarbonImmutable::instance($ahora ?? now());
        $desde = $hasta->subDays($this->ajustes->entero('periodo_adherencia_dias') - 1)->startOfDay();

        return [$desde, $hasta];
    }

    /**
     * Periodo inmediatamente anterior al actual y de la misma duración (para la tendencia).
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function periodoAnterior(?CarbonInterface $ahora = null): array
    {
        [$desde] = $this->periodoActual($ahora);
        $dias = $this->ajustes->entero('periodo_adherencia_dias');

        return [$desde->subDays($dias), $desde->subSecond()];
    }

    /**
     * Resumen por tratamiento en una sola consulta.
     *
     * @param  iterable<int>  $tratamientoIds
     * @return array<int, array{tomadas: int, total: int, porcentaje: int|null, nivel: NivelAdherencia}>
     */
    public function porTratamiento(iterable $tratamientoIds, CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $ids = collect($tratamientoIds)->values();

        $filas = Toma::query()
            ->selectRaw('tratamiento_id, SUM(estado = ?) AS tomadas, COUNT(*) AS total', [EstadoToma::Tomada->value])
            ->whereIn('tratamiento_id', $ids)
            // Las tomas a demanda y las extra no estaban programadas: no cuentan para la adherencia ni el semáforo.
            ->where('a_demanda', false)
            ->where('extra', false)
            // Sin "Seguimiento en la app", el medicamento no cuenta.
            ->whereHas('tratamiento', fn ($q) => $q->where('seguimiento_app', true))
            ->whereBetween('programada_para', [$desde, $hasta])
            ->whereIn('estado', [EstadoToma::Tomada, EstadoToma::NoTomada, EstadoToma::SinRegistro])
            ->groupBy('tratamiento_id')
            ->get()
            ->keyBy('tratamiento_id');

        return $ids->mapWithKeys(function (int $id) use ($filas): array {
            $tomadas = (int) ($filas[$id]->tomadas ?? 0);
            $total = (int) ($filas[$id]->total ?? 0);
            $porcentaje = $total > 0 ? (int) round($tomadas / $total * 100) : null;

            return [$id => ['tomadas' => $tomadas, 'total' => $total, 'porcentaje' => $porcentaje, 'nivel' => $this->nivel($porcentaje)]];
        })->all();
    }

    /**
     * Porcentaje de un tratamiento en el periodo actual.
     */
    public function porcentaje(Tratamiento $tratamiento, ?CarbonInterface $desde = null, ?CarbonInterface $hasta = null): ?int
    {
        [$desdeDefecto, $hastaDefecto] = $this->periodoActual();

        return $this->porTratamiento([$tratamiento->id], $desde ?? $desdeDefecto, $hasta ?? $hastaDefecto)[$tratamiento->id]['porcentaje'];
    }

    /**
     * Color del semáforo según los umbrales configurados.
     */
    public function nivel(?int $porcentaje): NivelAdherencia
    {
        return NivelAdherencia::desdePorcentaje(
            $porcentaje,
            $this->ajustes->entero('umbral_buena'),
            $this->ajustes->entero('umbral_mejorable'),
        );
    }

    /**
     * Estado del paciente: el peor color de sus medicamentos.
     *
     * @param  iterable<NivelAdherencia>  $niveles
     */
    public function estadoPaciente(iterable $niveles): NivelAdherencia
    {
        return collect($niveles)->reduce(
            fn (NivelAdherencia $peor, NivelAdherencia $nivel): NivelAdherencia => $nivel->gravedad() > $peor->gravedad() ? $nivel : $peor,
            NivelAdherencia::SinDatos,
        );
    }

    /**
     * Tendencia comparando el periodo actual con el anterior: 'mejora', 'estable' o 'empeora'.
     */
    public function tendencia(?int $actual, ?int $anterior): string
    {
        if ($actual === null || $anterior === null) {
            return 'estable';
        }

        $umbral = $this->ajustes->entero('puntos_tendencia');

        return match (true) {
            $actual - $anterior >= $umbral => 'mejora',
            $anterior - $actual >= $umbral => 'empeora',
            default => 'estable',
        };
    }
}
