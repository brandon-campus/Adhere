<?php

namespace App\Filament\Resources\Guias\Pages;

use App\Filament\Resources\Guias\GuiaResource;
use Filament\Resources\Pages\EditRecord;

class EditGuia extends EditRecord
{
    protected static string $resource = GuiaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
