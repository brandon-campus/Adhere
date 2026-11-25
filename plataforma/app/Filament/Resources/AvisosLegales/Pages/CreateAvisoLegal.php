<?php

namespace App\Filament\Resources\AvisosLegales\Pages;

use App\Filament\Resources\AvisosLegales\AvisoLegalResource;
use App\Filament\Support\LimpiaTraducciones;
use Filament\Resources\Pages\CreateRecord;

class CreateAvisoLegal extends CreateRecord
{
    use LimpiaTraducciones;

    protected static string $resource = AvisoLegalResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
