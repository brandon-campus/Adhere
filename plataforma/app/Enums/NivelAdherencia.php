<?php

namespace App\Enums;

/** Semáforo del panel clínico. Umbrales configurables (PRD §5.9). */
enum NivelAdherencia: string
{
    case Buena = 'buena';
    case Mejorable = 'mejorable';
    case Critica = 'critica';
    case SinDatos = 'sin_datos';

    public static function desdePorcentaje(?int $porcentaje, int $umbralBuena, int $umbralMejorable): self
    {
        return match (true) {
            $porcentaje === null => self::SinDatos,
            $porcentaje >= $umbralBuena => self::Buena,
            $porcentaje >= $umbralMejorable => self::Mejorable,
            default => self::Critica,
        };
    }

    /** Gravedad para ordenar y para calcular el estado del paciente (el peor de sus medicamentos). */
    public function gravedad(): int
    {
        return match ($this) {
            self::Critica => 3,
            self::Mejorable => 2,
            self::Buena => 1,
            self::SinDatos => 0,
        };
    }

    public function etiqueta(): string
    {
        return __("enums.nivel.{$this->value}");
    }
}
