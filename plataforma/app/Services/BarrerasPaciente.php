<?php

namespace App\Services;

use App\Enums\DimensionOms;
use App\Enums\EstadoToma;
use App\Models\Barrera;
use App\Models\BarreraDetectada;
use App\Models\Paciente;
use App\Models\TomaBarrera;
use Illuminate\Support\Collection;

/**
 * Barreras de un paciente para el panel clínico, con las dos fuentes juntas y el mismo periodo:
 * - los motivos que marca al no tomar una dosis (`toma_barrera`);
 * - lo que detecta el asistente (`barreras_detectadas`), solo la clasificación.
 * La tabla por medicamento y el resumen por dimensión salen de aquí, para que siempre coincidan.
 */
class BarrerasPaciente
{
    /**
     * Días hacia atrás que se tienen en cuenta.
     */
    public const DIAS = 90;

    /**
     * Un elemento por cada vez que se reportó o detectó una barrera, de la más reciente a la más antigua.
     * Los motivos marcados solo cuentan para los tratamientos activos.
     *
     * @return Collection<int, array{tratamiento_id: int|null, barrera: Barrera|null, nombre: string, dimension: DimensionOms|null}>
     */
    public function registros(Paciente $paciente): Collection
    {
        $desde = now()->subDays(self::DIAS);

        $motivos = TomaBarrera::query()
            ->select('toma_barrera.*', 'tomas.tratamiento_id', 'tomas.programada_para')
            ->join('tomas', 'tomas.id', '=', 'toma_barrera.toma_id')
            ->join('tratamientos', 'tratamientos.id', '=', 'tomas.tratamiento_id')
            ->where('tratamientos.paciente_id', $paciente->id)
            ->where('tratamientos.activo', true)
            ->where('tomas.estado', EstadoToma::NoTomada)
            ->where('tomas.programada_para', '>=', $desde)
            ->with('barrera')
            ->orderByDesc('tomas.programada_para')
            ->get()
            ->map(fn (TomaBarrera $motivo): array => [
                'tratamiento_id' => (int) $motivo->tratamiento_id,
                'barrera' => $motivo->barrera,
                'nombre' => $motivo->barrera?->nombreClinico() ?? __('Otro motivo'),
                'dimension' => $motivo->barrera?->dimension_oms,
            ]);

        // Cuentan todas las detecciones (el médico ya no las confirma ni las descarta).
        $detecciones = $paciente->barrerasDetectadas()
            ->where('created_at', '>=', $desde)
            ->with('barrera')
            ->latest()
            ->latest('id')
            ->get()
            ->map(fn (BarreraDetectada $deteccion): array => [
                'tratamiento_id' => $deteccion->tratamiento_id,
                'barrera' => $deteccion->barrera,
                'nombre' => $deteccion->barrera?->nombreClinico() ?? $deteccion->subbarrera,
                'dimension' => $deteccion->barrera?->dimension_oms ?? DimensionOms::desdeTexto($deteccion->dimension),
            ]);

        return $motivos->toBase()->concat($detecciones);
    }

    /**
     * Barreras agrupadas por nombre (sin mayúsculas ni acentos), con su dimensión y número de veces.
     *
     * @param  Collection<int, array{tratamiento_id: int|null, barrera: Barrera|null, nombre: string, dimension: DimensionOms|null}>  $registros
     * @return Collection<int, array{nombre: string, dimension: DimensionOms|null, veces: int}>
     */
    public function agrupar(Collection $registros): Collection
    {
        return $registros
            ->groupBy(fn (array $registro): string => AsistentePaciente::normalizar($registro['nombre']))
            ->map(fn (Collection $grupo): array => [
                'nombre' => $grupo->first()['nombre'],
                'dimension' => $grupo->first()['dimension'],
                'veces' => $grupo->count(),
            ])
            ->sortByDesc('veces')
            ->values();
    }

    /**
     * Total por dimensión de la OMS. "Sin clasificar" (dimensión null) solo aparece si hay alguna.
     *
     * @param  Collection<int, array{tratamiento_id: int|null, barrera: Barrera|null, nombre: string, dimension: DimensionOms|null}>  $registros
     * @return Collection<int, array{dimension: DimensionOms|null, total: int}>
     */
    public function porDimension(Collection $registros): Collection
    {
        $sinClasificar = $registros->whereNull('dimension')->count();

        return collect(DimensionOms::cases())
            ->map(fn (DimensionOms $dimension): array => [
                'dimension' => $dimension,
                'total' => $registros->where('dimension', $dimension)->count(),
            ])
            ->when($sinClasificar > 0, fn (Collection $filas): Collection => $filas->push(['dimension' => null, 'total' => $sinClasificar]));
    }
}
