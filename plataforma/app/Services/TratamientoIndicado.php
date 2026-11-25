<?php

namespace App\Services;

use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Tratamiento;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Tratamiento que el profesional indica a un paciente pendiente de registro (PRD §5.9).
 * Se guarda como medicación sin pauta real, con los horarios en `pauta_propuesta`.
 * Al registrarse, el paciente lo confirma o lo cambia; los cambios se avisan al profesional.
 */
class TratamientoIndicado
{
    /**
     * @param  list<int>  $enfermedades
     * @param  list<array{farmaco_id: int|string, cantidad: float|string, unidad: string, horas: list<string>, dias: list<int|string>, duracion_valor?: int|string|null, duracion_unidad: string}>  $tratamientos
     */
    public function guardar(Paciente $paciente, array $enfermedades, array $tratamientos): void
    {
        DB::transaction(function () use ($paciente, $enfermedades, $tratamientos): void {
            $paciente->enfermedades()->sync($enfermedades);
            $paciente->tratamientos()->whereDoesntHave('pautas')->delete();

            foreach ($tratamientos as $datos) {
                $normalizado = self::normalizar($datos);

                $paciente->tratamientos()->create([
                    'farmaco_id' => (int) $datos['farmaco_id'],
                    'cantidad' => $normalizado['cantidad'],
                    'unidad' => $normalizado['unidad'],
                    'pauta_propuesta' => array_intersect_key($normalizado, array_flip(['horas', 'dias', 'duracion_valor', 'duracion_unidad'])),
                ]);
            }
        });
    }

    /**
     * Medicación indicada por el profesional y aún no confirmada por el paciente.
     *
     * @return Collection<int, Tratamiento>
     */
    public function propuesta(Paciente $paciente): Collection
    {
        return $paciente->tratamientos()->whereDoesntHave('pautas')->with('farmaco')->orderBy('id')->get();
    }

    /**
     * Diferencias entre lo indicado por el profesional y lo que envía el paciente al registrarse.
     *
     * @param  Collection<int, Tratamiento>  $propuesta
     * @param  list<array<string, mixed>>  $enviados
     * @return list<array{tipo: 'quitado'|'anadido'|'modificado', medicamento: string, antes: array<string, mixed>|null, despues: array<string, mixed>|null}>
     */
    public function cambios(Collection $propuesta, array $enviados): array
    {
        $cambios = [];
        $nombres = Farmaco::query()->whereIn('id', collect($enviados)->pluck('farmaco_id')->filter())->pluck('nombre_comercial', 'id');
        $porFarmaco = collect($enviados)->filter(fn (array $t): bool => filled($t['farmaco_id'] ?? null))->keyBy(fn (array $t): int => (int) $t['farmaco_id']);

        foreach ($propuesta as $tratamiento) {
            $antes = self::normalizar(['cantidad' => $tratamiento->cantidad, 'unidad' => $tratamiento->unidad, ...($tratamiento->pauta_propuesta ?? [])]);
            $enviado = $porFarmaco->get($tratamiento->farmaco_id);

            if ($enviado === null) {
                $cambios[] = ['tipo' => 'quitado', 'medicamento' => $tratamiento->farmaco->nombre_comercial, 'antes' => $antes, 'despues' => null];

                continue;
            }

            $despues = self::normalizar($enviado);
            // Una precarga sin horarios (hecha desde administración) solo fija cantidad y unidad.
            $comparables = $tratamiento->pauta_propuesta === null ? ['cantidad', 'unidad'] : array_keys($antes);

            if (array_intersect_key($antes, array_flip($comparables)) != array_intersect_key($despues, array_flip($comparables))) {
                $cambios[] = ['tipo' => 'modificado', 'medicamento' => $tratamiento->farmaco->nombre_comercial, 'antes' => $antes, 'despues' => $despues];
            }
        }

        $propuestos = $propuesta->pluck('farmaco_id')->all();

        foreach ($enviados as $enviado) {
            $farmacoId = filled($enviado['farmaco_id'] ?? null) ? (int) $enviado['farmaco_id'] : null;

            if ($farmacoId === null || ! in_array($farmacoId, $propuestos, true)) {
                $cambios[] = [
                    'tipo' => 'anadido',
                    'medicamento' => $farmacoId !== null ? (string) $nombres->get($farmacoId) : trim((string) ($enviado['nombre_libre'] ?? '')),
                    'antes' => null,
                    'despues' => self::normalizar($enviado),
                ];
            }
        }

        return $cambios;
    }

    /**
     * Forma canónica de una pauta para guardarla y compararla.
     *
     * @param  array<string, mixed>  $datos
     * @return array{cantidad: float, unidad: string, horas: list<string>, dias: list<int>, duracion_unidad: string, duracion_valor: int|null}
     */
    public static function normalizar(array $datos): array
    {
        $unidadDuracion = (string) ($datos['duracion_unidad'] ?? 'indefinido');
        $horas = collect($datos['horas'] ?? [])->map(fn ($h): string => substr((string) $h, 0, 5))->unique()->sort()->values()->all();
        $dias = collect($datos['dias'] ?? [1, 2, 3, 4, 5, 6, 7])->map(fn ($d): int => (int) $d)->unique()->sort()->values()->all();

        return [
            'cantidad' => (float) ($datos['cantidad'] ?? 1),
            'unidad' => (string) ($datos['unidad'] ?? ''),
            'horas' => $horas,
            'dias' => $dias,
            'duracion_unidad' => $unidadDuracion,
            'duracion_valor' => $unidadDuracion === 'indefinido' || blank($datos['duracion_valor'] ?? null) ? null : (int) $datos['duracion_valor'],
        ];
    }
}
