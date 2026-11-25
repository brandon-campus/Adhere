<?php

namespace App\Filament\Resources\AvisosLegales\Pages;

use App\Filament\Resources\AvisosLegales\AvisoLegalResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAvisosLegales extends ListRecords
{
    protected static string $resource = AvisoLegalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
