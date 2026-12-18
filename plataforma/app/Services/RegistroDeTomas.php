<?php

namespace App\Services;

use App\Enums\EstadoToma;
use App\Enums\OrigenToma;
use App\Exceptions\TomaDuplicadaException;
use App\Exceptions\TomaNoRegistrableException;
use App\Models\Paciente;
use App\Models\Toma;
use App\Models\TomaBarrera;
use App\Models\Tratamiento;
use Illuminate\Support\Facades\DB;

/**
 * Registro de tomas por parte del paciente: "Sí" o "No la tomé" (con barreras).
 */
class RegistroDeTomas
{
    public function __construct(private Ajustes $ajustes) {}

    /**
     * Marca la toma como tomada y descuenta el inventario.
     *
     * Si esa toma ya estaba tomada y el paciente lo confirma, registra una toma extra (p. ej. analgésicos).
     * Con `adelantada`, el paciente confirmó registrar ya su próxima toma de otro día.
     *
     * @throws TomaDuplicadaException si la toma ya está tomada o si registró el mismo medicamento hace menos de la ventana configurada
     * @throws TomaNoRegistrableException
     */
    public function marcarTomada(Toma $toma, Paciente $paciente, OrigenToma $origen = OrigenToma::App, bool $confirmarDuplicado = false, bool $adelantada = false): void
    {
        if ($toma->estado === EstadoToma::Tomada && ! $toma->extra && ! $toma->a_demanda) {
            if (! $confirmarDuplicado) {
                throw new TomaDuplicadaException($toma);
            }

            $this->registrarExtra($toma, $paciente);

            return;
        }

        $this->asegurarRegistrable($toma, $adelantada);

        if (! $confirmarDuplicado && ($reciente = $this->tomaReciente($toma)) !== null) {
            throw new TomaDuplicadaException($reciente);
        }

        DB::transaction(function () use ($toma, $paciente, $origen): void {
            $toma->update([
                'estado' => EstadoToma::Tomada,
                'registrada_en' => now(),
                'registrada_por_type' => $paciente->getMorphClass(),
                'registrada_por_id' => $paciente->id,
                'origen' => $origen,
            ]);

            $tratamiento = $toma->tratamiento;

            if ($tratamiento->inventario !== null) {
                $tratamiento->update(['inventario' => max(0, $tratamiento->inventario - (int) ceil($toma->unidades()))]);
            }
        });
    }

    /**
     * Registra una toma de un medicamento a demanda en este momento: se crea ya tomada y marcada como
     * a demanda (no cuenta para la adherencia). Descuenta el inventario como cualquier toma.
     *
     * @throws TomaNoRegistrableException si el medicamento no está en curso o no es a demanda
     */
    public function registrarADemanda(Tratamiento $tratamiento, Paciente $paciente): Toma
    {
        $pauta = $tratamiento->pautaVigente;

        if (! $tratamiento->activo || ! $tratamiento->seguimiento_app || $pauta === null || ! $pauta->a_demanda) {
            throw new TomaNoRegistrableException(__('Este medicamento no es a demanda.'));
        }

        return DB::transaction(function () use ($tratamiento, $paciente, $pauta): Toma {
            $ahora = now();

            $toma = Toma::query()->create([
                'tratamiento_id' => $tratamiento->id,
                'pauta_id' => $pauta->id,
                'programada_para' => $ahora,
                'a_demanda' => true,
                'estado' => EstadoToma::Tomada,
                'registrada_en' => $ahora,
                'registrada_por_type' => $paciente->getMorphClass(),
                'registrada_por_id' => $paciente->id,
                'origen' => OrigenToma::App,
            ]);

            if ($tratamiento->inventario !== null) {
                $tratamiento->update(['inventario' => max(0, $tratamiento->inventario - (int) ceil((float) $tratamiento->cantidad))]);
            }

            return $toma;
        });
    }

    /**
     * Marca la toma como no tomada y guarda el motivo: una barrera del catálogo, o null si es otra cosa.
     *
     * @throws TomaNoRegistrableException
     */
    public function marcarNoTomada(Toma $toma, Paciente $paciente, ?int $barreraId, OrigenToma $origen = OrigenToma::App): void
    {
        $this->asegurarRegistrable($toma);

        DB::transaction(function () use ($toma, $paciente, $barreraId, $origen): void {
            $toma->update([
                'estado' => EstadoToma::NoTomada,
                'registrada_en' => now(),
                'registrada_por_type' => $paciente->getMorphClass(),
                'registrada_por_id' => $paciente->id,
                'origen' => $origen,
            ]);

            TomaBarrera::query()->create(['toma_id' => $toma->id, 'barrera_id' => $barreraId]);
        });
    }

    /**
     * Registro diario: guarda juntas las respuestas de varias tomas. No avisa de duplicados, porque dos
     * tomas del mismo medicamento se registran a la vez. Las que ya no se pueden registrar (por ejemplo,
     * porque se envió dos veces) se dejan como están.
     *
     * @param  array<int, array{tomada: bool, barrera_id: int|null}>  $respuestas  por id de toma
     * @return list<int> ids de las tomas registradas
     */
    public function registrarVarias(Paciente $paciente, array $respuestas): array
    {
        return DB::transaction(function () use ($paciente, $respuestas): array {
            $tomas = Toma::query()
                ->whereKey(array_keys($respuestas))
                ->whereRelation('tratamiento', 'paciente_id', $paciente->id)
                ->with('tratamiento')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $registradas = [];

            foreach ($tomas as $toma) {
                try {
                    $this->asegurarRegistrable($toma);
                } catch (TomaNoRegistrableException) {
                    continue;
                }

                $respuesta = $respuestas[$toma->id];

                if ($respuesta['tomada']) {
                    $this->marcarTomada($toma, $paciente, OrigenToma::RegistroDiario, confirmarDuplicado: true);
                } else {
                    $this->marcarNoTomada($toma, $paciente, $respuesta['barrera_id'], OrigenToma::RegistroDiario);
                }

                $registradas[] = $toma->id;
            }

            return $registradas;
        });
    }

    /**
     * Se registran tomas sin respuesta (pendientes o vencidas) a cualquier hora: la hora programada es para la
     * alarma, no para impedir el registro (pedido de la clienta, 27/11). Lejos de esa hora, la app pide
     * confirmación sin bloquear. Una toma de días siguientes solo se registra si el paciente lo confirma
     * (`adelantada`) y es la próxima de ese medicamento: así no se adelantan varios días.
     *
     * @throws TomaNoRegistrableException
     */
    public function asegurarRegistrable(Toma $toma, bool $adelantada = false): void
    {
        if (! $toma->sinRespuesta()) {
            throw new TomaNoRegistrableException(__('Esta toma ya está registrada.'));
        }

        if ($toma->programada_para->greaterThan(today()->endOfDay()) && (! $adelantada || ! $this->esLaProxima($toma))) {
            throw new TomaNoRegistrableException(__('Esta toma es de otro día.'));
        }
    }

    /**
     * Si es la primera toma sin registrar que queda de su medicamento.
     */
    private function esLaProxima(Toma $toma): bool
    {
        $primera = $toma->tratamiento->tomas()
            ->where('estado', EstadoToma::Pendiente)
            ->where('extra', false)
            ->where('programada_para', '>', now())
            ->min('programada_para');

        return $primera !== null && $toma->programada_para->equalTo($primera);
    }

    /**
     * Toma extra: otra toma de un momento que ya estaba tomado. Se crea aparte de la programada, ya tomada
     * y marcada como extra (no cuenta para la adherencia). Descuenta el inventario como cualquier toma.
     */
    public function registrarExtra(Toma $programada, Paciente $paciente): Toma
    {
        return DB::transaction(function () use ($programada, $paciente): Toma {
            $ahora = now();

            $extra = Toma::query()->create([
                'tratamiento_id' => $programada->tratamiento_id,
                'pauta_id' => $programada->pauta_id,
                'programada_para' => $ahora,
                'cantidad' => $programada->cantidad,
                'extra' => true,
                'estado' => EstadoToma::Tomada,
                'registrada_en' => $ahora,
                'registrada_por_type' => $paciente->getMorphClass(),
                'registrada_por_id' => $paciente->id,
                'origen' => OrigenToma::App,
            ]);

            $tratamiento = $programada->tratamiento;

            if ($tratamiento->inventario !== null) {
                $tratamiento->update(['inventario' => max(0, $tratamiento->inventario - (int) ceil($programada->unidades()))]);
            }

            return $extra;
        });
    }

    /**
     * Última toma del mismo tratamiento registrada como tomada, si está dentro de la ventana de duplicados.
     */
    private function tomaReciente(Toma $toma): ?Toma
    {
        $ventana = $this->ajustes->entero('ventana_duplicados_minutos');

        return Toma::query()
            ->where('tratamiento_id', $toma->tratamiento_id)
            ->whereKeyNot($toma->id)
            ->where('estado', EstadoToma::Tomada)
            ->where('registrada_en', '>=', now()->subMinutes($ventana))
            ->latest('registrada_en')
            ->first();
    }
}
