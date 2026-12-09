<?php

namespace App\Support;

/**
 * Texto breve de una pauta para el panel clínico, por ejemplo
 * "1 comprimido · 08:00, 20:00 · todos los días · sin fecha de fin".
 */
class ResumenPauta
{
    /**
     * @param  array{cantidad?: float|int|string|null, unidad?: string|null, horas?: list<string>, dias?: list<int>, duracion_unidad?: string|null, duracion_valor?: int|null}  $pauta
     */
    public static function texto(array $pauta): string
    {
        $partes = [];

        if (! empty($pauta['a_demanda'])) {
            $partes[] = __('A demanda');
        } elseif (Momentos::tieneDosis($pauta['momentos'] ?? null)) {
            // Pauta por momentos: "1-0-1 comprimidos (mañana - tarde - noche)". Las horas son del paciente.
            $cantidades = Momentos::normalizar($pauta['momentos']);
            $partes[] = Momentos::corta($cantidades).' '.self::unidad((string) ($pauta['unidad'] ?? ''), max(2, array_sum($cantidades))).' '.__('(mañana - tarde - noche)');
        } else {
            if (isset($pauta['cantidad'], $pauta['unidad'])) {
                $cantidad = (float) $pauta['cantidad'];
                $partes[] = self::numero($cantidad).' '.self::unidad($pauta['unidad'], $cantidad);
            }

            if (! empty($pauta['horas'])) {
                $partes[] = implode(', ', $pauta['horas']);
            }
        }

        if (! empty($pauta['dias'])) {
            $partes[] = count($pauta['dias']) === 7
                ? __('todos los días')
                : collect($pauta['dias'])->map(fn (int $dia): string => self::dias()[$dia] ?? '')->join(' ');
        }

        if (! empty($pauta['duracion_unidad'])) {
            $partes[] = match ($pauta['duracion_unidad']) {
                'dias' => trans_choice('{1} durante :count día|[2,*] durante :count días', (int) $pauta['duracion_valor']),
                'semanas' => trans_choice('{1} durante :count semana|[2,*] durante :count semanas', (int) $pauta['duracion_valor']),
                'meses' => trans_choice('{1} durante :count mes|[2,*] durante :count meses', (int) $pauta['duracion_valor']),
                default => __('sin fecha de fin'),
            };
        }

        return implode(' · ', $partes);
    }

    private static function numero(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 2, ',', ''), '0'), ',');
    }

    private static function unidad(string $unidad, float $cantidad): string
    {
        $singular = $cantidad <= 1;

        return match ($unidad) {
            'comprimido' => $singular ? __('comprimido') : __('comprimidos'),
            'capsula' => $singular ? __('cápsula') : __('cápsulas'),
            'gota' => $singular ? __('gota') : __('gotas'),
            'sobre' => $singular ? __('sobre') : __('sobres'),
            default => $unidad,
        };
    }

    /**
     * @return array<int, string>
     */
    private static function dias(): array
    {
        return [1 => __('L'), 2 => __('M'), 3 => __('X'), 4 => __('J'), 5 => __('V'), 6 => __('S'), 7 => __('D')];
    }
}
