<?php

namespace App\Filament\Resources\Barreras\Pages;

use App\Filament\Resources\Barreras\BarreraResource;
use App\Filament\Support\LimpiaTraducciones;
use Filament\Resources\Pages\EditRecord;

class EditBarrera extends EditRecord
{
    use LimpiaTraducciones;

    protected static string $resource = BarreraResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
