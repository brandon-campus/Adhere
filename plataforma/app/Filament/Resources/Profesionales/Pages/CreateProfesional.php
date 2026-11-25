<?php

namespace App\Filament\Resources\Profesionales\Pages;

use App\Enums\Rol;
use App\Filament\Resources\Profesionales\ProfesionalResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateProfesional extends CreateRecord
{
    protected static string $resource = ProfesionalResource::class;

    private ?string $passwordTemporal = null;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $this->passwordTemporal = ProfesionalResource::generarPassword();

        return User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'rol' => $data['rol'],
            'centro_id' => $data['rol'] === Rol::Superadmin->value ? null : $data['centro_id'],
            'password' => $this->passwordTemporal,
            'debe_cambiar_password' => true,
        ]);
    }

    protected function getCreatedNotification(): null
    {
        return null;
    }

    protected function afterCreate(): void
    {
        ProfesionalResource::notificarPassword($this->getRecord(), $this->passwordTemporal);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
