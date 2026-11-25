<?php

namespace App\Services;

use App\Enums\EstadoToma;
use App\Models\Paciente;
use App\Models\Toma;
use App\Models\Tratamiento;
use Illuminate\Database\Eloquent\Collection;

/**
 * Datos de la pantalla Inicio de la app del paciente.
 */
class InicioPaciente
{
    public function __construct(private AdherenciaService $adherencia, private Ajustes $ajustes) {}

    /**
     * @return array{pendientes: Collection<int, Toma>, registradas: Collection<int, Toma>, candidatas: Collection<int, Toma>, adherencia_mes: array{tomadas: int, total: int, porcentaje: int|null}, inventario_bajo: \Illuminate\Support\Collection<int, array{tratamiento: Tratamiento, dias: int}>, proximas: Collection<int, Toma>}
     */
    public function datos(Paciente $paciente): array
    {
        $tomasHoy = $paciente->tomas()
            ->with('tratamiento.farmaco')
            ->whereBetween('programada_para', [today(), today()->endOfDay()])
            ->orderBy('programada_para')
            ->get();

        $pendientes = $tomasHoy->filter(fn (Toma $t): bool => in_array($t->estado, [EstadoToma::Pendiente, EstadoToma::SinRegistro], true))->values();
        // Solo se ofrecen las tomas que el servidor acepta registrar (ver RegistroDeTomas::asegurarRegistrable).
        $limite = now()->addMinutes(config('adhere.minutos_adelanto_registro'));

        return [
            'pendientes' => $pendientes,
            'registradas' => $tomasHoy->diff($pendientes)->sortByDesc('programada_para')->values(),
            'candidatas' => $pendientes->filter(fn (Toma $t): bool => $t->programada_para->lessThanOrEqualTo($limite))->values(),
            'adherencia_mes' => $this->adherenciaDelMes($paciente),
            'inventario_bajo' => $this->inventarioBajo($paciente),
            'proximas' => $pendientes->isEmpty() ? $this->proximasDespuesDeHoy($paciente) : new Collection,
        ];
    }

    /**
     * Cuando hoy ya no quedan tomas: las del siguiente horario programado (mismo día y hora).
     *
     * @return Collection<int, Toma>
     */
    private function proximasDespuesDeHoy(Paciente $paciente): Collection
    {
        $primera = $paciente->tomas()
            ->where('estado', EstadoToma::Pendiente)
            ->where('programada_para', '>', today()->endOfDay())
            ->min('programada_para');

        if ($primera === null) {
            return new Collection;
        }

        return $paciente->tomas()
            ->with('tratamiento.farmaco')
            ->where('estado', EstadoToma::Pendiente)
            ->where('programada_para', $primera)
            ->get();
    }

    /**
     * @return array{tomadas: int, total: int, porcentaje: int|null}
     */
    private function adherenciaDelMes(Paciente $paciente): array
    {
        $resumen = collect($this->adherencia->porTratamiento(
            $paciente->tratamientos()->pluck('id'),
            now()->startOfMonth(),
            now(),
        ));
        $total = $resumen->sum('total');
        $tomadas = $resumen->sum('tomadas');

        return ['tomadas' => $tomadas, 'total' => $total, 'porcentaje' => $total > 0 ? (int) round($tomadas / $total * 100) : null];
    }

    /**
     * Tratamientos cuyo inventario cubre menos días que el umbral configurado.
     *
     * @return \Illuminate\Support\Collection<int, array{tratamiento: Tratamiento, dias: int}>
     */
    private function inventarioBajo(Paciente $paciente): \Illuminate\Support\Collection
    {
        $umbral = $this->ajustes->entero('dias_aviso_inventario');

        return $paciente->tratamientos()
            ->where('activo', true)
            ->whereNotNull('inventario')
            ->with(['farmaco', 'pautaVigente'])
            ->get()
            ->map(fn (Tratamiento $t): array => ['tratamiento' => $t, 'dias' => self::diasDeInventario($t)])
            ->filter(fn (array $fila): bool => $fila['dias'] !== null && $fila['dias'] < $umbral)
            ->values();
    }

    /**
     * Días de tratamiento que cubre el inventario actual según la pauta vigente.
     */
    public static function diasDeInventario(Tratamiento $tratamiento): ?int
    {
        $pauta = $tratamiento->pautaVigente;

        if ($tratamiento->inventario === null || $pauta === null) {
            return null;
        }

        $porDia = count($pauta->horas) * (float) $tratamiento->cantidad * count($pauta->dias) / 7;

        return $porDia > 0 ? (int) floor($tratamiento->inventario / $porDia) : null;
    }
}
