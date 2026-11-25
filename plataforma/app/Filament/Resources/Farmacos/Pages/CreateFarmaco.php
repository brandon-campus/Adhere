<?php

namespace App\Filament\Resources\Farmacos\Pages;

use App\Filament\Resources\Farmacos\FarmacoResource;
use App\Filament\Support\LimpiaTraducciones;
use Filament\Resources\Pages\CreateRecord;

class CreateFarmaco extends CreateRecord
{
    use LimpiaTraducciones;

    protected static string $resource = FarmacoResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
