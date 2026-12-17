<?php

namespace App\Filament\Resources\Profesionales\Pages;

use App\Enums\Rol;
use App\Filament\Resources\Profesionales\ProfesionalResource;
use Filament\Resources\Pages\EditRecord;

class EditProfesional extends EditRecord
{
    protected static string $resource = ProfesionalResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['rol'] ?? null) === Rol::Superadmin->value) {
            $data['centro_id'] = null;
        }

        // La profesión solo corresponde a los profesionales sanitarios (el campo no llega si está oculto).
        $data['profesion'] ??= null;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
