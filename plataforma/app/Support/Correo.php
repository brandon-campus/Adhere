<?php

namespace App\Support;

/**
 * Si la app puede enviar correos de verdad. Con los mailers "log" o "array" (desarrollo)
 * o sin remitente, las opciones que envían correo no se muestran.
 */
class Correo
{
    public static function disponible(): bool
    {
        $mailer = (string) config('mail.default');

        return ! in_array($mailer, ['', 'log', 'array'], true)
            && filled(config("mail.mailers.{$mailer}"))
            && filled(config('mail.from.address'));
    }
}
