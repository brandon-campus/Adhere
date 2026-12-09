<?php

namespace App\Services;

use App\Models\Pauta;
use App\Models\Tratamiento;
use App\Support\Momentos;

/**
 * Convierte los datos anteriores a la pauta por momentos (27/11), sin borrar tomas:
 * - Pautas vigentes por horas: si cada hora cae en un momento distinto (antes de las 13:00 mañana,
 *   de 13:00 a 19:59 tarde, desde las 20:00 noche), pasan a pauta por momentos con la misma hora y
 *   cantidad, así que sus tomas no cambian. Si dos horas caen en el mismo momento, se quedan por horas.
 * - Propuestas del profesional aún no confirmadas: las horas se convierten en unidades por momento.
 */
class ConversionPautasAMomentos
{
    /**
     * @return array{pautas: int, propuestas: int}
     */
    public function convertirTodo(): array
    {
        $pautas = 0;
        $propuestas = 0;

        Pauta::query()->whereNull('reemplazada_at')->whereNull('momentos')->with('tratamiento')->each(function (Pauta $pauta) use (&$pautas): void {
            $pautas += (int) $this->convertirPauta($pauta);
        });

        Tratamiento::query()->whereNotNull('pauta_propuesta')->whereDoesntHave('pautas')->each(function (Tratamiento $tratamiento) use (&$propuestas): void {
            $propuestas += (int) $this->convertirPropuesta($tratamiento);
        });

        return ['pautas' => $pautas, 'propuestas' => $propuestas];
    }

    public function convertirPauta(Pauta $pauta): bool
    {
        $horas = collect($pauta->horas ?? [])->map(fn ($h): string => substr((string) $h, 0, 5));

        if ($pauta->porMomentos() || $horas->isEmpty()) {
            return false;
        }

        $porMomento = $horas->groupBy(fn (string $hora): string => Momentos::deHora($hora));

        // Dos tomas en el mismo momento no caben en una pauta por momentos sin juntarlas.
        if ($porMomento->contains(fn ($grupo): bool => $grupo->count() > 1)) {
            return false;
        }

        $cantidad = (float) $pauta->tratamiento->cantidad;

        $pauta->update([
            'momentos' => $porMomento
                ->map(fn ($grupo): array => ['cantidad' => $cantidad, 'hora' => $grupo->first()])
                ->sortKeysUsing(fn (string $a, string $b): int => array_search($a, Momentos::MOMENTOS, true) <=> array_search($b, Momentos::MOMENTOS, true))
                ->all(),
        ]);

        return true;
    }

    public function convertirPropuesta(Tratamiento $tratamiento): bool
    {
        $propuesta = $tratamiento->pauta_propuesta ?? [];

        if (isset($propuesta['momentos']) || empty($propuesta['horas'])) {
            return false;
        }

        $momentos = Momentos::desdeHoras(
            collect($propuesta['horas'])->map(fn ($h): string => substr((string) $h, 0, 5))->all(),
            (float) $tratamiento->cantidad,
        );
        unset($propuesta['horas']);

        $tratamiento->update([
            'pauta_propuesta' => ['momentos' => $momentos, ...$propuesta],
            'cantidad' => max($momentos),
        ]);

        return true;
    }
}
