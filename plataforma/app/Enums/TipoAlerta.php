<?php

namespace App\Enums;

enum TipoAlerta: string
{
    case Critica = 'critica';
    case SinRegistro = 'sin_registro';
    case Inventario = 'inventario';
    case CambiosRegistro = 'cambios_registro';
    case Urgencia = 'urgencia';

    public function etiqueta(): string
    {
        return __("enums.tipo_alerta.{$this->value}");
    }

    /**
     * Tipos que recalcula `alertas:generar` según el estado actual del paciente.
     * Las demás alertas se crean por un hecho puntual y solo desaparecen al revisarlas.
     *
     * @return list<self>
     */
    public static function calculadas(): array
    {
        return [self::Critica, self::SinRegistro, self::Inventario];
    }
}
