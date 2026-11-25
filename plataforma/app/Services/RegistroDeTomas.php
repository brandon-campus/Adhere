<?php

namespace App\Services;

use App\Enums\EstadoToma;
use App\Enums\OrigenToma;
use App\Exceptions\TomaDuplicadaException;
use App\Exceptions\TomaNoRegistrableException;
use App\Models\Barrera;
use App\Models\Paciente;
use App\Models\Toma;
use App\Models\TomaBarrera;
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
     * @throws TomaDuplicadaException si ya registró el mismo medicamento hace menos de la ventana configurada
     * @throws TomaNoRegistrableException
     */
    public function marcarTomada(Toma $toma, Paciente $paciente, OrigenToma $origen = OrigenToma::App, bool $confirmarDuplicado = false): void
    {
        $this->asegurarRegistrable($toma);

        if (! $confirmarDuplicado && ($minutos = $this->minutosDesdeTomaReciente($toma)) !== null) {
            throw new TomaDuplicadaException($minutos);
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
                $tratamiento->update(['inventario' => max(0, $tratamiento->inventario - (int) ceil((float) $tratamiento->cantidad))]);
            }
        });
    }

    /**
     * Marca la toma como no tomada y guarda los motivos (barreras).
     *
     * @param  list<int>  $barreraIds
     *
     * @throws TomaNoRegistrableException
     */
    public function marcarNoTomada(Toma $toma, Paciente $paciente, array $barreraIds, ?string $otroMotivo = null): void
    {
        $this->asegurarRegistrable($toma);

        DB::transaction(function () use ($toma, $paciente, $barreraIds, $otroMotivo): void {
            $toma->update([
                'estado' => EstadoToma::NoTomada,
                'registrada_en' => now(),
                'registrada_por_type' => $paciente->getMorphClass(),
                'registrada_por_id' => $paciente->id,
                'origen' => OrigenToma::App,
            ]);

            $validas = Barrera::query()->where('activa', true)->whereIn('id', $barreraIds)->pluck('id');

            foreach ($validas as $barreraId) {
                TomaBarrera::query()->create(['toma_id' => $toma->id, 'barrera_id' => $barreraId]);
            }

            if (filled($otroMotivo)) {
                TomaBarrera::query()->create(['toma_id' => $toma->id, 'barrera_id' => null, 'texto_libre' => trim($otroMotivo)]);
            }
        });
    }

    /**
     * Solo se registran tomas sin respuesta (pendientes o vencidas) y que no estén lejos en el futuro.
     *
     * @throws TomaNoRegistrableException
     */
    public function asegurarRegistrable(Toma $toma): void
    {
        if (! in_array($toma->estado, [EstadoToma::Pendiente, EstadoToma::SinRegistro], true)) {
            throw new TomaNoRegistrableException(__('Esta toma ya está registrada.'));
        }

        if ($toma->programada_para->greaterThan(now()->addMinutes(config('adhere.minutos_adelanto_registro')))) {
            throw new TomaNoRegistrableException(__('Todavía falta mucho para esta toma.'));
        }
    }

    /**
     * Minutos desde la última toma del mismo tratamiento registrada como tomada, si está dentro de la ventana.
     */
    private function minutosDesdeTomaReciente(Toma $toma): ?int
    {
        $ventana = $this->ajustes->entero('ventana_duplicados_minutos');

        $reciente = Toma::query()
            ->where('tratamiento_id', $toma->tratamiento_id)
            ->whereKeyNot($toma->id)
            ->where('estado', EstadoToma::Tomada)
            ->where('registrada_en', '>=', now()->subMinutes($ventana))
            ->max('registrada_en');

        return $reciente === null ? null : max(1, (int) round(now()->diffInMinutes($reciente, true)));
    }
}
