<?php

namespace App\Filament\Resources\Enfermedades\Pages;

use App\Filament\Resources\Enfermedades\EnfermedadResource;
use App\Filament\Support\LimpiaTraducciones;
use Filament\Resources\Pages\CreateRecord;

class CreateEnfermedad extends CreateRecord
{
    use LimpiaTraducciones;

    protected static string $resource = EnfermedadResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
