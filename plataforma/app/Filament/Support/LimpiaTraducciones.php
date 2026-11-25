<?php

namespace App\Filament\Support;

/**
 * Para páginas Create/Edit de modelos traducibles: descarta las traducciones vacías.
 */
trait LimpiaTraducciones
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->limpiarTraducciones($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->limpiarTraducciones($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function limpiarTraducciones(array $data): array
    {
        $modelo = static::getResource()::getModel();

        return Traducible::limpiar($data, (new $modelo)->getTranslatableAttributes());
    }
}
