<?php

namespace App\Services;

use App\Enums\EstadoToma;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Pauta;
use App\Models\Tratamiento;
use Carbon\CarbonImmutable;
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
                'cantidad' => $datos['cantidad'],
                'unidad' => $datos['unidad'],
            ]);

            $this->nuevaPauta($tratamiento, $datos);

            return $tratamiento;
        });
    }

    /**
     * "Modificar alarmas": la pauta anterior queda como histórico y las tomas futuras pendientes se regeneran.
     *
     * @param  array{horas: list<string>, dias: list<int|string>, duracion_valor?: int|string|null, duracion_unidad: string}  $datos
     */
    public function cambiarPauta(Tratamiento $tratamiento, array $datos): Pauta
    {
        return DB::transaction(function () use ($tratamiento, $datos): Pauta {
            $tratamiento->pautas()->whereNull('reemplazada_at')->update(['reemplazada_at' => now()]);
            $this->borrarTomasFuturas($tratamiento);

            return $this->nuevaPauta($tratamiento, $datos);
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
     * @param  array{horas: list<string>, dias: list<int|string>, duracion_valor?: int|string|null, duracion_unidad: string}  $datos
     */
    private function nuevaPauta(Tratamiento $tratamiento, array $datos): Pauta
    {
        $inicio = CarbonImmutable::today();
        $indefinido = $datos['duracion_unidad'] === 'indefinido';

        $pauta = Pauta::query()->create([
            'tratamiento_id' => $tratamiento->id,
            'horas' => collect($datos['horas'])->unique()->sort()->values()->all(),
            'dias' => collect($datos['dias'])->map(fn ($dia): int => (int) $dia)->unique()->sort()->values()->all(),
            'inicio' => $inicio,
            'fin' => $this->fin($inicio, $datos['duracion_unidad'], $datos['duracion_valor'] ?? null),
            'duracion_valor' => $indefinido ? null : (int) $datos['duracion_valor'],
            'duracion_unidad' => $indefinido ? null : $datos['duracion_unidad'],
        ]);

        $this->materializador->materializar($pauta, now(), now()->addDays(config('adhere.horizonte_tomas_dias'))->endOfDay());

        return $pauta;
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
