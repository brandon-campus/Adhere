<?php

namespace App\Services;

use App\Enums\EstadoToma;
use App\Enums\NivelAdherencia;
use App\Models\Paciente;
use App\Models\Tratamiento;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Datos del listado "Pacientes activos" del panel clínico.
 */
class ResumenClinico
{
    public function __construct(private AdherenciaService $adherencia) {}

    /**
     * Pacientes visibles para el profesional, con su semáforo por medicamento.
     * Número de consultas constante, independiente del número de pacientes.
     *
     * @return Collection<int, array{paciente: Paciente, medicamentos: Collection<int, array{tratamiento: Tratamiento, porcentaje: int|null, nivel: NivelAdherencia}>, estado: NivelAdherencia, tendencia: string, ultima_toma: string|null, notas: int}>
     */
    public function listado(User $profesional): Collection
    {
        $pacientes = Paciente::query()
            ->visiblesPara($profesional)
            ->activos()
            ->with([
                'enfermedades',
                'tratamientos' => fn (HasMany $q): HasMany => $q->where('activo', true)->with(['farmaco', 'pautaVigente']),
            ])
            ->withMax(['tomas as ultima_toma' => fn (Builder $q): Builder => $q->where('estado', EstadoToma::Tomada)], 'registrada_en')
            ->withCount('notasClinicas')
            ->orderBy('codigo')
            ->get();

        $ids = $pacientes->flatMap->tratamientos->pluck('id');
        [$desde, $hasta] = $this->adherencia->periodoActual();
        [$desdeAnterior, $hastaAnterior] = $this->adherencia->periodoAnterior();
        $actual = $this->adherencia->porTratamiento($ids, $desde, $hasta);
        $anterior = $this->adherencia->porTratamiento($ids, $desdeAnterior, $hastaAnterior);

        return $pacientes->map(function (Paciente $paciente) use ($actual, $anterior): array {
            $medicamentos = $paciente->tratamientos->map(fn (Tratamiento $tratamiento): array => [
                'tratamiento' => $tratamiento,
                'porcentaje' => $actual[$tratamiento->id]['porcentaje'],
                'nivel' => $actual[$tratamiento->id]['nivel'],
            ]);

            return [
                'paciente' => $paciente,
                'medicamentos' => $medicamentos,
                'estado' => $this->adherencia->estadoPaciente($medicamentos->pluck('nivel')),
                'tendencia' => $this->adherencia->tendencia(
                    $this->global($paciente, $actual),
                    $this->global($paciente, $anterior),
                ),
                'ultima_toma' => $paciente->ultima_toma,
                'notas' => $paciente->notas_clinicas_count,
            ];
        })->sortByDesc(fn (array $fila): int => $fila['estado']->gravedad())->values();
    }

    /**
     * Adherencia global del paciente (todas sus tomas) a partir del resumen por tratamiento.
     *
     * @param  array<int, array{tomadas: int, total: int}>  $resumen
     */
    private function global(Paciente $paciente, array $resumen): ?int
    {
        $filas = $paciente->tratamientos->map(fn (Tratamiento $t): array => $resumen[$t->id]);
        $total = $filas->sum('total');

        return $total > 0 ? (int) round($filas->sum('tomadas') / $total * 100) : null;
    }
}
