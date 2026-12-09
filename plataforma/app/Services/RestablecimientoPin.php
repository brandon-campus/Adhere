<?php

namespace App\Services;

use App\Models\AuditoriaAcceso;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * El profesional restablece el PIN de un paciente que lo olvidó. Se genera un PIN temporal que
 * el paciente debe cambiar al entrar; no se deja la cuenta sin PIN porque los códigos son
 * cortos y cualquiera podría reclamarla.
 */
class RestablecimientoPin
{
    public const ACCION_AUDITORIA = 'restablecer_pin';

    /**
     * Devuelve el PIN temporal en claro para mostrarlo una sola vez al profesional.
     */
    public function restablecer(Paciente $paciente, User $profesional, ?string $ip = null): string
    {
        $pin = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($paciente, $profesional, $ip, $pin): void {
            // El móvil vinculado puede ser el que se perdió: deja de tener acceso y de recibir avisos.
            $paciente->forceFill([
                'pin_hash' => $pin,
                'debe_cambiar_pin' => true,
                'dispositivo_token_hash' => null,
            ])->save();

            $paciente->pushSubscriptions()->delete();

            AuditoriaAcceso::query()->create([
                'user_id' => $profesional->id,
                'paciente_id' => $paciente->id,
                'accion' => self::ACCION_AUDITORIA,
                'ip' => $ip,
            ]);
        });

        return $pin;
    }
}
