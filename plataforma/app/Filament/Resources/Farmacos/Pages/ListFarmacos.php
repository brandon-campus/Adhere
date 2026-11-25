<?php

namespace App\Filament\Resources\Farmacos\Pages;

use App\Filament\Resources\Farmacos\FarmacoResource;
use App\Services\ImportadorFarmacos;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListFarmacos extends ListRecords
{
    protected static string $resource = FarmacoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('importar')
                    ->label('Importar CSV')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->modalHeading('Importar fármacos desde CSV')
                    ->modalDescription('Desde Excel: «Guardar como» → «CSV UTF-8». Si un fármaco ya existe (mismo nombre comercial, principio activo y concentración) se actualiza; los textos vacíos no borran los existentes.')
                    ->schema([
                        FileUpload::make('archivo')
                            ->label('Archivo CSV')
                            ->disk('local')
                            ->directory('importaciones')
                            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                            ->maxSize(5120)
                            ->required(),
                    ])
                    ->modalSubmitActionLabel('Importar')
                    ->action(function (array $data, ImportadorFarmacos $importador): void {
                        $disco = Storage::disk('local');
                        $resultado = $importador->importar($disco->path($data['archivo']));
                        $disco->delete($data['archivo']);

                        $resumen = "{$resultado['creados']} creados · {$resultado['actualizados']} actualizados";

                        if ($resultado['errores'] === []) {
                            Notification::make()->success()->title('Importación completada')->body($resumen)->send();

                            return;
                        }

                        Notification::make()
                            ->warning()
                            ->title('Importación con errores')
                            ->body($resumen.'. Filas no importadas:<br>'.collect($resultado['errores'])->take(10)->map(fn (string $error): string => e($error))->implode('<br>')
                                .(count($resultado['errores']) > 10 ? '<br>… y '.(count($resultado['errores']) - 10).' más.' : ''))
                            ->persistent()
                            ->send();
                    }),
                Action::make('plantilla')
                    ->label('Descargar plantilla')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(fn (): StreamedResponse => response()->streamDownload(
                        function (): void {
                            echo ImportadorFarmacos::plantilla();
                        },
                        'plantilla-farmacos.csv',
                        ['Content-Type' => 'text/csv; charset=UTF-8'],
                    )),
            ])
                ->label('Importar')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->button()
                ->color('gray'),
            CreateAction::make(),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'todos' => Tab::make('Todos'),
            'pendientes' => Tab::make('Pendientes de revisión')
                ->badge(fn (): int => FarmacoResource::getModel()::query()->where('pendiente_revision', true)->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('pendiente_revision', true)),
        ];
    }
}
