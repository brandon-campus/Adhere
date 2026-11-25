<?php

namespace App\Filament\Resources\Contenidos\Pages;

use App\Filament\Resources\Contenidos\ContenidoResource;
use App\Filament\Support\LimpiaTraducciones;
use Filament\Resources\Pages\CreateRecord;

class CreateContenido extends CreateRecord
{
    use LimpiaTraducciones;

    protected static string $resource = ContenidoResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
