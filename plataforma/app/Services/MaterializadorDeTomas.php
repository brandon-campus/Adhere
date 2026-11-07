<?php

namespace App\Services;

use App\Enums\EstadoPaciente;
use App\Enums\EstadoToma;
use App\Models\Pauta;
use App\Models\Toma;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;

/**
 * Convierte las pautas en filas de `tomas` (una por toma programada).
 *
 * Tener las tomas materializadas permite que "Próximas tomas", los recordatorios,
 * las alertas y el cálculo de adherencia lean todos de la misma tabla.
 */
class MaterializadorDeTomas
{
    public function __construct(private Ajustes $ajustes) {}

    /**
     * Crea las tomas de una pauta entre dos instantes. Es idempotente
     * (índice único tratamiento + hora programada).
     *
     * @return int Tomas nuevas creadas.
     */
    public function materializar(Pauta $pauta, CarbonInterface $desde, CarbonInterface $hasta): int
    {
        if ($pauta->reemplazada_at !== null) {
            return 0;
        }

        $desde = CarbonImmutable::instance($desde);
        $hasta = CarbonImmutable::instance($hasta);
        $primerDia = $desde->max($pauta->inicio->toImmutable()->startOfDay())->startOfDay();
        $ultimoDia = $pauta->fin ? $hasta->min($pauta->fin->toImmutable()->endOfDay()) : $hasta;

        if ($primerDia->greaterThan($ultimoDia)) {
            return 0;
        }

        $filas = [];
        $ahora = now();

        foreach (CarbonPeriod::create($primerDia, '1 day', $ultimoDia->startOfDay()) as $dia) {
            if (! in_array($dia->dayOfWeekIso, $pauta->dias, true)) {
                continue;
            }

            foreach ($pauta->horas as $hora) {
                $programada = CarbonImmutable::instance($dia)->setTimeFromTimeString($hora);

                if ($programada->lessThan($desde) || $programada->greaterThan($hasta)) {
                    continue;
                }

                $filas[] = [
                    'tratamiento_id' => $pauta->tratamiento_id,
                    'pauta_id' => $pauta->id,
                    'programada_para' => $programada,
                    'estado' => EstadoToma::Pendiente->value,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ];
            }
        }

        return $filas === [] ? 0 : Toma::query()->insertOrIgnore($filas);
    }

    /**
     * Materializa el horizonte configurado para todas las pautas vigentes de pacientes activos.
     *
     * @return int Tomas nuevas creadas.
     */
    public function materializarHorizonte(?CarbonInterface $desde = null): int
    {
        $desde = CarbonImmutable::instance($desde ?? now());
        $hasta = $desde->addDays(config('adhere.horizonte_tomas_dias'))->endOfDay();
        $creadas = 0;

        Pauta::query()
            ->whereNull('reemplazada_at')
            ->where(fn ($q) => $q->whereNull('fin')->orWhere('fin', '>=', $desde->toDateString()))
            ->whereHas('tratamiento', fn ($q) => $q->where('activo', true)
                ->whereHas('paciente', fn ($q) => $q->where('estado', EstadoPaciente::Activo)))
            ->chunkById(200, function ($pautas) use ($desde, $hasta, &$creadas): void {
                foreach ($pautas as $pauta) {
                    $creadas += $this->materializar($pauta, $desde, $hasta);
                }
            });

        return $creadas;
    }

    /**
     * Pasa a "sin registro" las tomas pendientes que vencieron hace más de N horas.
     *
     * @return int Tomas cerradas.
     */
    public function cerrarVencidas(?CarbonInterface $ahora = null): int
    {
        $limite = CarbonImmutable::instance($ahora ?? now())->subHours($this->ajustes->entero('horas_hasta_sin_registro'));

        return Toma::query()
            ->where('estado', EstadoToma::Pendiente)
            ->where('programada_para', '<', $limite)
            ->update(['estado' => EstadoToma::SinRegistro, 'updated_at' => now()]);
    }
}
