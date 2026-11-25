<?php

namespace App\Filament\Resources\Pacientes\Pages;

use App\Enums\EstadoPaciente;
use App\Filament\Resources\Pacientes\PacienteResource;
use App\Models\Centro;
use App\Models\Paciente;
use App\Services\CodigosPaciente;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreatePaciente extends CreateRecord
{
    protected static string $resource = PacienteResource::class;

    protected static ?string $title = 'Generar código de paciente';

    protected static bool $canCreateAnother = false;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Paciente {
            $centro = Centro::query()->findOrFail($data['centro_id']);

            $paciente = Paciente::query()->create([
                'codigo' => app(CodigosPaciente::class)->sugerir($centro),
                'centro_id' => $centro->id,
                'medico_id' => $data['medico_id'],
                'estado' => EstadoPaciente::Pendiente,
            ]);

            $paciente->enfermedades()->sync($data['enfermedades'] ?? []);

            return $paciente;
        });
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Código generado: '.$this->getRecord()->codigo)
            ->body('Entrégalo al paciente para que se registre en la app.')
            ->persistent();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index', ['tab' => EstadoPaciente::Pendiente->value]);
    }
}
