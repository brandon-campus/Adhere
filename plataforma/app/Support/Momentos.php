<?php

namespace App\Support;

/**
 * Pauta por momentos del día (Mañana · Tarde · Noche), como se indica en España: "1-0-1".
 * El profesional fija las unidades de cada momento y el paciente elige la hora de cada uno.
 */
class Momentos
{
    /**
     * @var list<string>
     */
    public const MOMENTOS = ['manana', 'tarde', 'noche'];

    /**
     * Horas propuestas al paciente por defecto.
     *
     * @var array<string, string>
     */
    public const HORAS_POR_DEFECTO = ['manana' => '09:00', 'tarde' => '15:00', 'noche' => '21:00'];

    /**
     * Unidades por momento con las tres claves y valores numéricos (0 si falta).
     *
     * @param  array<string, mixed>|null  $momentos
     * @return array{manana: float, tarde: float, noche: float}
     */
    public static function normalizar(?array $momentos): array
    {
        $resultado = [];

        foreach (self::MOMENTOS as $momento) {
            $valor = $momentos[$momento] ?? 0;
            // Admite tanto {manana: 1} como {manana: {cantidad: 1, hora: "09:00"}}.
            $valor = is_array($valor) ? ($valor['cantidad'] ?? 0) : $valor;
            $resultado[$momento] = round(max(0, (float) str_replace(',', '.', (string) $valor)), 2);
        }

        return $resultado;
    }

    /**
     * Si hay al menos un momento con unidades.
     *
     * @param  array<string, mixed>|null  $momentos
     */
    public static function tieneDosis(?array $momentos): bool
    {
        return $momentos !== null && array_sum(self::normalizar($momentos)) > 0;
    }

    /**
     * Momento del día de una hora: antes de las 13:00 mañana, de 13:00 a 19:59 tarde, desde las 20:00 noche.
     */
    public static function deHora(string $hora): string
    {
        $minutos = ((int) substr($hora, 0, 2)) * 60 + (int) substr($hora, 3, 2);

        return match (true) {
            $minutos < 13 * 60 => 'manana',
            $minutos < 20 * 60 => 'tarde',
            default => 'noche',
        };
    }

    /**
     * Unidades por momento a partir de una lista de horas y la cantidad de cada toma.
     *
     * @param  list<string>  $horas
     * @return array{manana: float, tarde: float, noche: float}
     */
    public static function desdeHoras(array $horas, float $cantidad): array
    {
        $resultado = self::normalizar([]);

        foreach ($horas as $hora) {
            $resultado[self::deHora($hora)] += $cantidad;
        }

        return $resultado;
    }

    /**
     * Forma corta: "1-0-1", "0,5-0-1".
     *
     * @param  array<string, mixed>|null  $momentos
     */
    public static function corta(?array $momentos): string
    {
        return collect(self::normalizar($momentos))
            ->map(fn (float $valor): string => self::numero($valor))
            ->join('-');
    }

    /**
     * Nombre visible de un momento.
     */
    public static function etiqueta(string $momento): string
    {
        return match ($momento) {
            'manana' => __('Mañana'),
            'tarde' => __('Tarde'),
            'noche' => __('Noche'),
            default => $momento,
        };
    }

    /**
     * Número con coma decimal y sin ceros sobrantes: 1 → "1", 0.5 → "0,5".
     */
    public static function numero(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 2, ',', ''), '0'), ',');
    }
}
