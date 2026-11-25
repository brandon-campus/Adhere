<?php

namespace App\Filament\Resources\Barreras\Pages;

use App\Filament\Resources\Barreras\BarreraResource;
use App\Filament\Support\LimpiaTraducciones;
use Filament\Resources\Pages\CreateRecord;

class CreateBarrera extends CreateRecord
{
    use LimpiaTraducciones;

    protected static string $resource = BarreraResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
