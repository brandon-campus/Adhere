<?php

namespace App\Services;

use App\Enums\EstadoToma;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Pauta;
use App\Models\Tratamiento;
use App\Support\Momentos;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Altas, cambios de horario y bajas de medicamentos del paciente.
 * Toda modificación regenera las tomas futuras para que sigan la pauta vigente.
 */
class PlanTratamientos
{
    public function __construct(private MaterializadorDeTomas $materializador) {}

    /**
     * Crea un tratamiento con su pauta y genera sus tomas.
     *
     * @param  array{farmaco_id?: int|string|null, nombre_libre?: string|null, cantidad: float|int|string, unidad: string, horas: list<string>, dias: list<int|string>, duracion_valor?: int|string|null, duracion_unidad: string}  $datos
     */
    public function crear(Paciente $paciente, array $datos): Tratamiento
    {
        return DB::transaction(function () use ($paciente, $datos): Tratamiento {
            $farmacoId = $datos['farmaco_id'] ?? null;

            if ($farmacoId === null) {
                // "No encuentro mi medicamento": queda pendiente de revisión por el profesional [A CONFIRMAR].
                $farmacoId = Farmaco::query()->create([
                    'nombre_comercial' => trim((string) $datos['nombre_libre']),
                    'principio_activo' => '',
                    'unidades' => [$datos['unidad']],
                    'pendiente_revision' => true,
                    'activo' => true,
                ])->id;
            }

            $tratamiento = $paciente->tratamientos()->create([
                'farmaco_id' => $farmacoId,
                'concentracion' => $datos['concentracion'] ?? null,
                'forma_farmaceutica' => $datos['forma_farmaceutica'] ?? null,
                'nombre_comercial' => $datos['nombre_comercial'] ?? null,
                // Por momentos, la cantidad del tratamiento es solo de referencia (la mayor); cada toma lleva la suya.
                // A demanda, cada toma registrada es de una unidad salvo que llegue otra cantidad.
                'cantidad' => ! self::aDemanda($datos) && Momentos::tieneDosis($datos['momentos'] ?? null)
                    ? max(Momentos::normalizar($datos['momentos']))
                    : ($datos['cantidad'] ?? 1),
                'unidad' => $datos['unidad'],
            ]);

            $this->nuevaPauta($tratamiento, $datos);

            return $tratamiento;
        });
    }

    /**
     * "Modificar horario de las tomas": el paciente cambia solo las horas; los días y la fecha de fin se conservan.
     * La pauta anterior queda como histórico y las tomas futuras pendientes se regeneran.
     * En una pauta por momentos el paciente cambia la hora de cada momento; las unidades las fijó el profesional y se conservan.
     *
     * @param  array{horas?: list<string>, horas_momentos?: array<string, string>}  $datos
     */
    public function cambiarPauta(Tratamiento $tratamiento, array $datos): Pauta
    {
        return DB::transaction(function () use ($tratamiento, $datos): Pauta {
            $vigente = $tratamiento->pautaVigente;

            if ($vigente?->porMomentos()) {
                $datos['momentos'] = Momentos::normalizar($vigente->momentos);
            }

            // A demanda lo indica el profesional: el paciente no le pone horario.
            $datos['a_demanda'] = (bool) $vigente?->a_demanda;
            $datos['dias'] = $vigente?->dias ?? [1, 2, 3, 4, 5, 6, 7];
            $datos['duracion_unidad'] = $vigente?->duracion_unidad ?? 'indefinido';
            $datos['duracion_valor'] = $vigente?->duracion_valor;
            // Cambiar la hora no alarga el tratamiento.
            $datos['fin'] = $vigente?->fin;

            $tratamiento->pautas()->whereNull('reemplazada_at')->update(['reemplazada_at' => now()]);
            $this->borrarTomasFuturas($tratamiento);

            return $this->nuevaPauta($tratamiento, $datos);
        });
    }

    /**
     * El profesional cambia la pauta (unidades por momento, unidad, días o duración) de un tratamiento en curso.
     * Se conserva la hora que el paciente ya tenía en cada momento; un momento nuevo toma la hora por defecto y la pauta
     * queda con las horas por confirmar, para que el paciente las elija. El historial de tomas no se toca: solo se
     * regeneran las tomas futuras pendientes.
     *
     * @param  array{momentos: array<string, mixed>, unidad: string, dias: list<int|string>, duracion_valor?: int|string|null, duracion_unidad: string}  $datos
     */
    public function cambiarPautaPorProfesional(Tratamiento $tratamiento, array $datos): Pauta
    {
        return DB::transaction(function () use ($tratamiento, $datos): Pauta {
            $vigente = $tratamiento->pautaVigente;

            if (self::aDemanda($datos)) {
                // A demanda: sin horas que elegir.
                $datos['horas_por_confirmar'] = false;
                $tratamiento->update(['unidad' => $datos['unidad']]);
            } else {
                $horasActuales = $this->horasPorMomento($vigente);
                $momentos = array_filter(Momentos::normalizar($datos['momentos']));

                $datos['horas_momentos'] = array_intersect_key($horasActuales, $momentos);
                // Si aparece un momento sin hora elegida, el paciente debe elegirla (o heredarla si ya la tenía por confirmar).
                $datos['horas_por_confirmar'] = array_diff_key($momentos, $horasActuales) !== [] || (bool) $vigente?->horas_por_confirmar;

                $tratamiento->update(['unidad' => $datos['unidad'], 'cantidad' => max($momentos)]);
            }

            $tratamiento->pautas()->whereNull('reemplazada_at')->update(['reemplazada_at' => now()]);
            $this->borrarTomasFuturas($tratamiento);

            return $this->nuevaPauta($tratamiento, $datos);
        });
    }

    /**
     * Hora de cada momento en la pauta vigente: la elegida por el paciente o, en una pauta por horas,
     * la primera hora que cae en ese momento.
     *
     * @return array<string, string>
     */
    private function horasPorMomento(?Pauta $pauta): array
    {
        if ($pauta === null) {
            return [];
        }

        if ($pauta->porMomentos()) {
            return collect($pauta->momentos)->map(fn (array $m): string => substr((string) $m['hora'], 0, 5))->all();
        }

        return collect($pauta->horas)
            ->map(fn ($h): string => substr((string) $h, 0, 5))
            ->groupBy(fn (string $hora): string => Momentos::deHora($hora))
            ->map(fn ($grupo): string => $grupo->first())
            ->all();
    }

    /**
     * "Seguimiento en la app": apagado, se eliminan las tomas futuras pendientes y no se generan más; encendido,
     * se vuelven a generar desde ahora según la pauta vigente. El historial no se toca.
     */
    public function cambiarSeguimiento(Tratamiento $tratamiento, bool $seguimiento): void
    {
        DB::transaction(function () use ($tratamiento, $seguimiento): void {
            $tratamiento->update(['seguimiento_app' => $seguimiento]);

            if (! $seguimiento) {
                $this->borrarTomasFuturas($tratamiento);

                return;
            }

            $pauta = $tratamiento->pautaVigente()->first();

            if ($pauta !== null) {
                $this->materializador->materializar($pauta->setRelation('tratamiento', $tratamiento), now(), now()->addDays(config('adhere.horizonte_tomas_dias'))->endOfDay());
            }
        });
    }

    /**
     * Deja de tomar un medicamento: se conserva el historial, se eliminan las tomas futuras.
     */
    public function retirar(Tratamiento $tratamiento): void
    {
        DB::transaction(function () use ($tratamiento): void {
            $tratamiento->update(['activo' => false]);
            $tratamiento->pautas()->whereNull('reemplazada_at')->update(['reemplazada_at' => now()]);
            $this->borrarTomasFuturas($tratamiento);
        });
    }

    /**
     * @param  array{horas?: list<string>, momentos?: array<string, mixed>|null, horas_momentos?: array<string, string>, dias: list<int|string>, duracion_valor?: int|string|null, duracion_unidad: string, fin?: CarbonInterface|null}  $datos
     */
    private function nuevaPauta(Tratamiento $tratamiento, array $datos): Pauta
    {
        $inicio = CarbonImmutable::today();
        $indefinido = $datos['duracion_unidad'] === 'indefinido';
        $aDemanda = self::aDemanda($datos);
        $momentos = $aDemanda ? null : $this->momentosConHora($datos);
        $horas = match (true) {
            $aDemanda => [],
            $momentos !== null => array_column($momentos, 'hora'),
            default => $datos['horas'],
        };

        $pauta = Pauta::query()->create([
            'tratamiento_id' => $tratamiento->id,
            'momentos' => $momentos,
            'horas_por_confirmar' => ! $aDemanda && (bool) ($datos['horas_por_confirmar'] ?? false),
            'a_demanda' => $aDemanda,
            'horas' => collect($horas)->map(fn ($h): string => substr((string) $h, 0, 5))->unique()->sort()->values()->all(),
            'dias' => collect($datos['dias'])->map(fn ($dia): int => (int) $dia)->unique()->sort()->values()->all(),
            'inicio' => $inicio,
            'fin' => array_key_exists('fin', $datos) ? $datos['fin'] : $this->fin($inicio, $datos['duracion_unidad'], $datos['duracion_valor'] ?? null),
            'duracion_valor' => $indefinido ? null : (int) $datos['duracion_valor'],
            'duracion_unidad' => $indefinido ? null : $datos['duracion_unidad'],
        ]);

        $this->materializador->materializar($pauta, now(), now()->addDays(config('adhere.horizonte_tomas_dias'))->endOfDay());

        return $pauta;
    }

    /**
     * Momentos con dosis y la hora que eligió el paciente para cada uno (o la propuesta por defecto).
     * Null si la pauta es por horas.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, array{cantidad: float, hora: string}>|null
     */
    private function momentosConHora(array $datos): ?array
    {
        if (! Momentos::tieneDosis($datos['momentos'] ?? null)) {
            return null;
        }

        return collect(Momentos::normalizar($datos['momentos']))
            ->filter(fn (float $cantidad): bool => $cantidad > 0)
            ->map(fn (float $cantidad, string $momento): array => [
                'cantidad' => $cantidad,
                'hora' => substr((string) ($datos['horas_momentos'][$momento] ?? Momentos::HORAS_POR_DEFECTO[$momento]), 0, 5),
            ])
            ->all();
    }

    /**
     * Si el medicamento se indica a demanda (sin pauta fija).
     *
     * @param  array<string, mixed>  $datos
     */
    private static function aDemanda(array $datos): bool
    {
        return filter_var($datos['a_demanda'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    private function borrarTomasFuturas(Tratamiento $tratamiento): void
    {
        $tratamiento->tomas()
            ->where('estado', EstadoToma::Pendiente)
            ->where('programada_para', '>', now())
            ->delete();
    }

    private function fin(CarbonImmutable $inicio, string $unidad, int|string|null $valor): ?CarbonImmutable
    {
        $valor = (int) $valor;

        return match ($unidad) {
            'dias' => $inicio->addDays($valor - 1),
            'semanas' => $inicio->addWeeks($valor)->subDay(),
            'meses' => $inicio->addMonths($valor)->subDay(),
            default => null,
        };
    }
}
