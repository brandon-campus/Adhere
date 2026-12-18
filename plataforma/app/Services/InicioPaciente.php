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
     * @return array{terminados: Collection<int, Tratamiento>, pendientes: Collection<int, Toma>, registradas: Collection<int, Toma>, candidatas: Collection<int, Toma>, repetibles: Collection<int, Toma>, a_demanda: Collection<int, Tratamiento>, adherencia_mes: array{tomadas: int, total: int, porcentaje: int|null}, inventario_bajo: \Illuminate\Support\Collection<int, array{tratamiento: Tratamiento, dias: int}>, proximas: Collection<int, Toma>}
     */
    public function datos(Paciente $paciente): array
    {
        $tomasHoy = $this->tomasDeHoy($paciente);
        $pendientes = $tomasHoy->filter(fn (Toma $t): bool => $t->sinRespuesta())->values();
        $proximas = $pendientes->isEmpty() ? $this->proximasDespuesDeHoy($paciente) : new Collection;

        return [
            'pendientes' => $pendientes,
            'registradas' => $tomasHoy->diff($pendientes)->sortByDesc('programada_para')->values(),
            // Todas las pendientes de hoy se pueden registrar a cualquier hora, ordenadas por hora.
            'candidatas' => $pendientes,
            // Ya tomadas hoy: se puede registrar otra (toma extra) tras confirmarlo, p. ej. analgésicos.
            'repetibles' => $tomasHoy
                ->filter(fn (Toma $t): bool => $t->estado === EstadoToma::Tomada && ! $t->extra && ! $t->a_demanda)
                ->values(),
            // Medicamentos a demanda: se registran en cualquier momento desde "Registrar toma".
            'a_demanda' => $paciente->tratamientos()
                ->enSeguimiento()
                ->whereHas('pautaVigente', fn ($q) => $q->where('a_demanda', true))
                ->with('farmaco')
                ->orderBy('id')
                ->get(),
            'adherencia_mes' => $this->adherenciaDelMes($paciente),
            'inventario_bajo' => $this->inventarioBajo($paciente),
            // El profesional añadió o cambió la pauta: el paciente tiene que elegir la hora.
            'horas_por_confirmar' => $paciente->tratamientos()
                ->enSeguimiento()
                ->whereHas('pautaVigente', fn ($q) => $q->where('horas_por_confirmar', true))
                ->with(['farmaco', 'pautaVigente'])
                ->get(),
            // Sin tomas pendientes hoy: las siguientes, que también se pueden registrar ya tras confirmarlo.
            'proximas' => $proximas,
            // Sin nada que tomar: medicamentos cuya duración ya terminó, para que el paciente lo sepa.
            'terminados' => $pendientes->isEmpty() && $proximas->isEmpty() ? $this->terminados($paciente) : new Collection,
        ];
    }

    /**
     * Tomas de hoy que ve el paciente, por hora. Sin "Seguimiento en la app" no ve el medicamento ni sus tomas.
     *
     * @return Collection<int, Toma>
     */
    public function tomasDeHoy(Paciente $paciente): Collection
    {
        return $paciente->tomas()
            ->with('tratamiento.farmaco')
            ->whereHas('tratamiento', fn ($q) => $q->where('seguimiento_app', true))
            ->whereBetween('programada_para', [today(), today()->endOfDay()])
            ->orderBy('programada_para')
            ->get();
    }

    /**
     * Cuando hoy ya no quedan tomas: las del siguiente horario programado (mismo día y hora).
     *
     * @return Collection<int, Toma>
     */
    private function proximasDespuesDeHoy(Paciente $paciente): Collection
    {
        $siguientes = fn () => $paciente->tomas()
            ->whereHas('tratamiento', fn ($q) => $q->where('seguimiento_app', true))
            ->where('estado', EstadoToma::Pendiente)
            ->where('extra', false)
            ->where('programada_para', '>', today()->endOfDay());

        $primera = $siguientes()->min('programada_para');

        if ($primera === null) {
            return new Collection;
        }

        return $siguientes()
            ->with('tratamiento.farmaco')
            ->where('programada_para', $primera)
            ->get();
    }

    /**
     * Medicamentos en seguimiento cuya pauta vigente ya terminó (fecha de fin anterior a hoy).
     *
     * @return Collection<int, Tratamiento>
     */
    private function terminados(Paciente $paciente): Collection
    {
        return $paciente->tratamientos()
            ->enSeguimiento()
            ->whereHas('pautaVigente', fn ($q) => $q->whereNotNull('fin')->where('fin', '<', today()->toDateString()))
            ->with(['farmaco', 'pautaVigente'])
            ->get()
            ->sortByDesc(fn (Tratamiento $t) => $t->pautaVigente->fin)
            ->values();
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
            ->enSeguimiento()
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

        $porDia = $pauta->unidadesPorDia() * count($pauta->dias) / 7;

        return $porDia > 0 ? (int) floor($tratamiento->inventario / $porDia) : null;
    }
}
