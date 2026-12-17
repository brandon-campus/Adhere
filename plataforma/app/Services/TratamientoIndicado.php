<?php

namespace App\Services;

use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Tratamiento;
use App\Support\Momentos;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Tratamiento que el profesional indica a un paciente pendiente de registro (PRD §5.9).
 * Se guarda como medicación sin pauta real, con los horarios en `pauta_propuesta`.
 * Al registrarse, el paciente solo elige las horas; lo que añada se avisa al profesional.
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
                    'concentracion' => $datos['concentracion'] ?? null,
                    'forma_farmaceutica' => $datos['forma_farmaceutica'] ?? null,
                    'nombre_comercial' => $datos['nombre_comercial'] ?? null,
                    'cantidad' => $normalizado['cantidad'],
                    'unidad' => $normalizado['unidad'],
                    // El profesional indica unidades por momento (Mañana · Tarde · Noche); la hora la elige el paciente.
                    // `a_demanda` solo se guarda cuando lo es (las propuestas anteriores no lo llevan).
                    'pauta_propuesta' => array_intersect_key($normalizado, array_flip([
                        ...($normalizado['a_demanda'] ? ['a_demanda'] : []), 'momentos', 'dias', 'duracion_valor', 'duracion_unidad',
                    ])),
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
     * Medicamentos del registro con lo indicado por el profesional fijado: el paciente solo elige la hora de cada momento.
     * Unidades, días y duración salen siempre de la indicación, y un medicamento indicado no se puede quitar.
     * Una precarga sin pauta (hecha desde administración) no se fija: el horario lo configura el paciente.
     *
     * @param  Collection<int, Tratamiento>  $propuesta
     * @param  array<int|string, mixed>  $enviados
     * @return list<array<string, mixed>>
     */
    public function fijar(Collection $propuesta, array $enviados): array
    {
        $enviados = collect($enviados)->filter(fn (mixed $fila): bool => is_array($fila))->values();
        $conPauta = $propuesta->filter(fn (Tratamiento $t): bool => filter_var($t->pauta_propuesta['a_demanda'] ?? false, FILTER_VALIDATE_BOOLEAN)
            || Momentos::tieneDosis($t->pauta_propuesta['momentos'] ?? null));

        $fijados = $conPauta->map(function (Tratamiento $t) use ($enviados): array {
            $enviado = $enviados->first(fn (array $fila): bool => (int) ($fila['farmaco_id'] ?? 0) === $t->farmaco_id);
            $fila = ['farmaco_id' => $t->farmaco_id, 'unidad' => $t->unidad, ...$t->pauta_propuesta];

            if (Momentos::tieneDosis($t->pauta_propuesta['momentos'] ?? null)) {
                $horas = $enviado === null ? Momentos::HORAS_POR_DEFECTO : (array) ($enviado['horas_momentos'] ?? []);
                $fila['horas_momentos'] = array_intersect_key($horas, array_filter(Momentos::normalizar($t->pauta_propuesta['momentos'])));
            }

            return $fila;
        });

        return $fijados->toBase()
            ->concat($enviados->reject(fn (array $fila): bool => $conPauta->contains('farmaco_id', (int) ($fila['farmaco_id'] ?? 0))))
            ->values()
            ->all();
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
            // Una precarga sin pauta (hecha desde administración) solo fija cantidad y unidad. Con pauta por momentos,
            // las horas las elige el paciente: cambiarlas no es un cambio de tratamiento.
            $comparables = match (true) {
                $tratamiento->pauta_propuesta === null => ['cantidad', 'unidad'],
                $antes['momentos'] !== null || $antes['a_demanda'] => ['a_demanda', 'momentos', 'unidad', 'dias', 'duracion_unidad', 'duracion_valor'],
                default => array_keys($antes),
            };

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
     * @return array{cantidad: float, unidad: string, a_demanda: bool, momentos: array{manana: float, tarde: float, noche: float}|null, horas: list<string>, dias: list<int>, duracion_unidad: string, duracion_valor: int|null}
     */
    public static function normalizar(array $datos): array
    {
        $unidadDuracion = (string) ($datos['duracion_unidad'] ?? 'indefinido');
        // A demanda: sin pauta fija; se ignoran los momentos y las horas que lleguen.
        $aDemanda = filter_var($datos['a_demanda'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $momentos = ! $aDemanda && Momentos::tieneDosis($datos['momentos'] ?? null) ? Momentos::normalizar($datos['momentos']) : null;
        $horas = match (true) {
            $aDemanda => collect(),
            $momentos !== null => collect($datos['horas_momentos'] ?? [])->only(array_keys(array_filter($momentos)))->values(),
            default => collect($datos['horas'] ?? []),
        };
        $horas = $horas->map(fn ($h): string => substr((string) $h, 0, 5))->unique()->sort()->values()->all();
        $dias = collect($datos['dias'] ?? [1, 2, 3, 4, 5, 6, 7])->map(fn ($d): int => (int) $d)->unique()->sort()->values()->all();

        return [
            'cantidad' => $momentos !== null ? max($momentos) : (float) ($datos['cantidad'] ?? 1),
            'unidad' => (string) ($datos['unidad'] ?? ''),
            'a_demanda' => $aDemanda,
            'momentos' => $momentos,
            'horas' => $horas,
            'dias' => $dias,
            'duracion_unidad' => $unidadDuracion,
            'duracion_valor' => $unidadDuracion === 'indefinido' || blank($datos['duracion_valor'] ?? null) ? null : (int) $datos['duracion_valor'],
        ];
    }
}
