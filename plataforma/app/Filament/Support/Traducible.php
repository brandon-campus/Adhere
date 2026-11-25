<?php

namespace App\Filament\Support;

use Closure;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/**
 * Ayudas para los campos traducibles (spatie/laravel-translatable): una pestaña por
 * idioma con campos "campo.es", "campo.ca", "campo.en". El castellano es obligatorio.
 */
class Traducible
{
    public const NOMBRES = ['es' => 'Castellano', 'ca' => 'Català', 'en' => 'English'];

    /**
     * @param  Closure(string $idioma, bool $principal): array<int, mixed>  $campos
     */
    public static function pestanas(Closure $campos, string $titulo = 'Textos'): Tabs
    {
        return Tabs::make($titulo)
            ->tabs(array_map(
                fn (string $idioma): Tab => Tab::make(self::NOMBRES[$idioma] ?? $idioma)
                    ->key("idioma-{$idioma}")
                    ->schema($campos($idioma, $idioma === 'es')),
                config('adhere.idiomas'),
            ))
            ->columnSpanFull();
    }

    /**
     * Quita las traducciones vacías antes de guardar para que se use el idioma de respaldo.
     *
     * @param  array<string, mixed>  $data
     * @param  list<string>  $campos
     * @return array<string, mixed>
     */
    public static function limpiar(array $data, array $campos): array
    {
        foreach ($campos as $campo) {
            if (is_array($data[$campo] ?? null)) {
                $data[$campo] = array_filter($data[$campo], fn (mixed $valor): bool => filled($valor));
            }
        }

        return $data;
    }

    /**
     * Búsqueda insensible a mayúsculas en una columna JSON traducible (cualquier idioma).
     *
     * @return Closure(Builder, string): Builder
     */
    public static function busqueda(string $columna): Closure
    {
        return fn (Builder $query, string $search): Builder => $query->whereRaw(
            "LOWER(CAST({$columna} AS CHAR)) LIKE ?",
            ['%'.mb_strtolower($search).'%'],
        );
    }
}
