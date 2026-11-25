<?php

namespace App\Filament\Resources\Pacientes\Pages;

use App\Enums\EstadoPaciente;
use App\Filament\Resources\Pacientes\PacienteResource;
use App\Models\Paciente;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPacientes extends ListRecords
{
    protected static string $resource = PacienteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Generar código'),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $pestanas = ['todos' => Tab::make('Todos')];

        foreach (PacienteResource::estados() as $estado => $etiqueta) {
            $pestanas[$estado] = Tab::make($etiqueta)
                ->badge(fn (): int => Paciente::query()->where('estado', $estado)->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('estado', $estado));
        }

        return $pestanas;
    }

    public function getDefaultActiveTab(): string
    {
        return EstadoPaciente::Activo->value;
    }
}
