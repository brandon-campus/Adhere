<?php

namespace App\Services;

use App\Models\Configuracion;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Configuración general de Adhere: valores de config/adhere.php sobrescritos
 * por los que el superadministrador guarda en la tabla `configuraciones`.
 */
class Ajustes
{
    public const CACHE_KEY = 'adhere.ajustes';

    /**
     * Valor de un ajuste.
     */
    public function get(string $clave): mixed
    {
        $valores = $this->todos();

        if (! array_key_exists($clave, $valores)) {
            throw new InvalidArgumentException("Ajuste desconocido: {$clave}");
        }

        return $valores[$clave];
    }

    public function entero(string $clave): int
    {
        return (int) $this->get($clave);
    }

    /**
     * Todos los ajustes con sus valores efectivos.
     *
     * @return array<string, mixed>
     */
    public function todos(): array
    {
        $guardados = Cache::rememberForever(
            self::CACHE_KEY,
            fn (): array => Configuracion::query()->pluck('valor', 'clave')->all(),
        );

        return array_merge(config('adhere.ajustes'), array_intersect_key($guardados, config('adhere.ajustes')));
    }

    /**
     * Guarda un ajuste (solo claves conocidas).
     */
    public function set(string $clave, mixed $valor): void
    {
        if (! array_key_exists($clave, config('adhere.ajustes'))) {
            throw new InvalidArgumentException("Ajuste desconocido: {$clave}");
        }

        Configuracion::query()->updateOrCreate(['clave' => $clave], ['valor' => $valor]);
    }

    public function olvidar(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
