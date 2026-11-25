<?php

namespace App\Filament\Resources\Barreras\Pages;

use App\Filament\Resources\Barreras\BarreraResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBarreras extends ListRecords
{
    protected static string $resource = BarreraResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
