<?php

namespace App\Filament\Resources\Enfermedades\Pages;

use App\Filament\Resources\Enfermedades\EnfermedadResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEnfermedades extends ListRecords
{
    protected static string $resource = EnfermedadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
