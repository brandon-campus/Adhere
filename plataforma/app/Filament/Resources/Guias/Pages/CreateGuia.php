<?php

namespace App\Filament\Resources\Guias\Pages;

use App\Filament\Resources\Guias\GuiaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGuia extends CreateRecord
{
    protected static string $resource = GuiaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
