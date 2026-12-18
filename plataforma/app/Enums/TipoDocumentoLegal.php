<?php

namespace App\Enums;

/** Textos legales con versiones. El paciente da su consentimiento a la política de privacidad; el aviso legal solo informa. */
enum TipoDocumentoLegal: string
{
    case AvisoLegal = 'aviso_legal';
    case Privacidad = 'privacidad';

    /**
     * Nombre en administración.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::AvisoLegal => 'Aviso legal',
            self::Privacidad => 'Política de privacidad',
        };
    }
}
