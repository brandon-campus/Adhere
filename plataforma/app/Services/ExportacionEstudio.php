<?php

namespace App\Services;

use App\Enums\EstadoToma;
use App\Models\Toma;
use App\Models\Tratamiento;
use Carbon\CarbonInterface;
use Generator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Exportación CSV seudonimizada para el análisis del estudio (PRD §5.9).
 * El paciente se identifica solo por su código: nunca se exportan el teléfono,
 * el texto libre de las barreras ni las notas clínicas.
 */
class ExportacionEstudio
{
    public function __construct(private Ajustes $ajustes) {}

    /**
     * Una fila por paciente y medicamento con la adherencia del periodo.
     *
     * @return Generator<int, list<string|int|null>>
     */
    public function resumen(CarbonInterface $desde, CarbonInterface $hasta, ?int $centroId = null): Generator
    {
        yield ['codigo_paciente', 'centro', 'enfermedades', 'farmaco', 'principio_activo', 'tratamiento_activo', 'inicio', 'fase',
            'tomas_resueltas', 'tomadas', 'no_tomadas', 'sin_registro', 'adherencia_pct', 'barreras'];

        $resueltas = fn (Builder $tomas): Builder => $tomas
            ->where('a_demanda', false)
            ->where('extra', false)
            ->whereBetween('programada_para', [$desde, $hasta])
            ->whereIn('estado', [EstadoToma::Tomada, EstadoToma::NoTomada, EstadoToma::SinRegistro]);

        $tratamientos = Tratamiento::query()
            ->whereHas('tomas', $resueltas)
            ->when($centroId, fn (Builder $query) => $query->whereHas('paciente', fn (Builder $paciente) => $paciente->where('centro_id', $centroId)))
            ->with(['paciente.centro', 'paciente.enfermedades', 'farmaco', 'pautas'])
            ->withCount([
                'tomas as resueltas' => $resueltas,
                'tomas as tomadas' => fn (Builder $tomas) => $resueltas($tomas)->where('estado', EstadoToma::Tomada),
                'tomas as no_tomadas' => fn (Builder $tomas) => $resueltas($tomas)->where('estado', EstadoToma::NoTomada),
                'tomas as sin_registro' => fn (Builder $tomas) => $resueltas($tomas)->where('estado', EstadoToma::SinRegistro),
            ])
            ->orderBy('paciente_id')
            ->orderBy('id');

        $diasIniciacion = $this->ajustes->entero('dias_fase_iniciacion');

        foreach ($tratamientos->lazy(200) as $tratamiento) {
            $inicio = $tratamiento->pautas->min('inicio');
            $barreras = Toma::query()
                ->where('tratamiento_id', $tratamiento->id)
                ->whereBetween('programada_para', [$desde, $hasta])
                ->join('toma_barrera', 'toma_barrera.toma_id', '=', 'tomas.id')
                ->leftJoin('barreras', 'barreras.id', '=', 'toma_barrera.barrera_id')
                ->selectRaw("COALESCE(barreras.slug, 'otro') AS barrera, COUNT(*) AS total")
                ->groupBy('barrera')
                ->orderByDesc('total')
                ->pluck('total', 'barrera');

            yield [
                $tratamiento->paciente->codigo,
                $tratamiento->paciente->centro->codigo,
                $tratamiento->paciente->enfermedades->pluck('slug')->implode('|'),
                $tratamiento->farmaco->nombre_comercial,
                $tratamiento->farmaco->principio_activo,
                $tratamiento->activo ? 1 : 0,
                $inicio?->toDateString(),
                $inicio === null ? null : ($inicio->diffInDays($hasta) < $diasIniciacion ? 'iniciacion' : 'implementacion'),
                $tratamiento->resueltas,
                $tratamiento->tomadas,
                $tratamiento->no_tomadas,
                $tratamiento->sin_registro,
                $tratamiento->resueltas > 0 ? (int) round($tratamiento->tomadas / $tratamiento->resueltas * 100) : null,
                $barreras->map(fn (int $total, string $slug): string => "{$slug}:{$total}")->implode('|'),
            ];
        }
    }

    /**
     * Una fila por toma programada del periodo.
     *
     * @return Generator<int, list<string|int|null>>
     */
    public function detalleTomas(CarbonInterface $desde, CarbonInterface $hasta, ?int $centroId = null): Generator
    {
        yield ['codigo_paciente', 'centro', 'farmaco', 'principio_activo', 'programada_para', 'estado', 'registrada_en', 'origen', 'minutos_retraso', 'barreras'];

        $tomas = Toma::query()
            ->whereBetween('programada_para', [$desde, $hasta])
            ->when($centroId, fn (Builder $query) => $query->whereHas('tratamiento.paciente', fn (Builder $paciente) => $paciente->where('centro_id', $centroId)))
            ->with(['tratamiento.paciente.centro', 'tratamiento.farmaco', 'reportesBarrera.barrera'])
            ->orderBy('programada_para')
            ->orderBy('id');

        foreach ($tomas->lazy(500) as $toma) {
            yield [
                $toma->tratamiento->paciente->codigo,
                $toma->tratamiento->paciente->centro->codigo,
                $toma->tratamiento->farmaco->nombre_comercial,
                $toma->tratamiento->farmaco->principio_activo,
                $toma->programada_para->format('Y-m-d H:i'),
                $toma->estado->value,
                $toma->registrada_en?->format('Y-m-d H:i'),
                $toma->origen?->value,
                $toma->registrada_en ? (int) $toma->programada_para->diffInMinutes($toma->registrada_en) : null,
                $toma->reportesBarrera->map(fn ($reporte): string => $reporte->barrera?->slug ?? 'otro')->implode('|'),
            ];
        }
    }

    /**
     * Escribe las filas como CSV (UTF-8 con BOM y ";" para que Excel lo abra bien).
     *
     * @param  iterable<list<string|int|null>>  $filas
     * @param  resource  $destino
     */
    public function escribirCsv(iterable $filas, $destino): void
    {
        fwrite($destino, "\u{FEFF}");

        foreach ($filas as $fila) {
            fputcsv($destino, $fila, ';', escape: '');
        }
    }
}
