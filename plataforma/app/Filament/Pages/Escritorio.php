<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard;
use Illuminate\Contracts\Support\Htmlable;

class Escritorio extends Dashboard
{
    public function getTitle(): string|Htmlable
    {
        return 'Escritorio';
    }

    public function getSubheading(): ?string
    {
        return 'Estado del piloto a '.now()->translatedFormat('l j \d\e F, H:i');
    }

    /**
     * @return int|array<string, int|null>
     */
    public function getColumns(): int|array
    {
        return ['md' => 2];
    }
}
