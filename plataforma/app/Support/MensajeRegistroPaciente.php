<?php

namespace App\Support;

use App\Models\Paciente;

/**
 * Pasos y mensaje para que un paciente se registre en la app con su código.
 * Lo usan la hoja impresa y el botón "Compartir". Nunca incluye datos de salud.
 */
class MensajeRegistroPaciente
{
    /**
     * @return list<string>
     */
    public static function pasos(Paciente $paciente): array
    {
        return [
            __('Abre el enlace en tu móvil.'),
            __('Pulsa «Siguiente» y acepta el aviso legal.'),
            __('Escribe tu código: :codigo', ['codigo' => $paciente->codigo]),
            __('Elige un PIN de 4 números y guárdalo.'),
            __('Añade la app a tu pantalla de inicio y activa los avisos.'),
        ];
    }

    /**
     * Texto listo para pegar en WhatsApp o en un correo.
     */
    public static function texto(Paciente $paciente): string
    {
        $pasos = collect(self::pasos($paciente))->map(fn (string $paso, int $i): string => ($i + 1).'. '.$paso)->join("\n");

        return __('Hola. Para usar Adhere, la app que te ayuda a seguir tu tratamiento, regístrate desde tu móvil:')
            ."\n\n".route('paciente.bienvenida')
            ."\n\n".__('Tu código: :codigo', ['codigo' => $paciente->codigo])
            ."\n\n".$pasos;
    }
}
