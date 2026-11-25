<?php

namespace App\Services;

use App\Enums\EstadoPaciente;
use App\Enums\EstadoToma;
use App\Models\Paciente;
use App\Models\Toma;
use Illuminate\Support\Facades\DB;

/**
 * Desactivar y reactivar pacientes desde la administración. Un paciente desactivado
 * pierde el acceso desde su móvil, deja de recibir avisos y no genera tomas nuevas;
 * su historial se conserva.
 */
class ActivacionPaciente
{
    public function __construct(private MaterializadorDeTomas $materializador) {}

    public function desactivar(Paciente $paciente): void
    {
        DB::transaction(function () use ($paciente): void {
            $paciente->forceFill([
                'estado' => EstadoPaciente::Inactivo,
                'desactivado_at' => now(),
                'dispositivo_token_hash' => null,
            ])->save();

            $paciente->pushSubscriptions()->delete();

            // Las tomas futuras sin registrar se borran para que no cuenten como "sin registro".
            Toma::query()
                ->whereIn('tratamiento_id', $paciente->tratamientos()->select('id'))
                ->where('estado', EstadoToma::Pendiente)
                ->where('programada_para', '>', now())
                ->delete();
        });
    }

    /**
     * Vuelve a "activo" si ya había vinculado un móvil (tendrá que iniciar sesión con
     * código + PIN) o a "pendiente" si el código nunca se canjeó.
     */
    public function reactivar(Paciente $paciente): void
    {
        $paciente->forceFill([
            'estado' => $paciente->vinculado_at ? EstadoPaciente::Activo : EstadoPaciente::Pendiente,
            'desactivado_at' => null,
        ])->save();

        if ($paciente->estado === EstadoPaciente::Activo) {
            $this->materializador->materializarHorizonte();
        }
    }
}
