<?php

namespace App\Filament\Resources\Barreras\Pages;

use App\Filament\Resources\Barreras\BarreraResource;
use App\Services\ImportadorBarreras;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListBarreras extends ListRecords
{
    protected static string $resource = BarreraResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('importar')
                    ->label('Importar Excel')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->modalHeading('Importar barreras desde Excel')
                    ->modalDescription('Usa las columnas del Excel de barreras de Adhere. Las barreras con un ID nuevo se añaden. Las que ya existen no se modifican: solo se completan sus campos vacíos.')
                    ->schema([
                        FileUpload::make('archivo')
                            ->label('Archivo Excel (.xlsx)')
                            ->disk('local')
                            ->directory('importaciones')
                            ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                            ->maxSize(5120)
                            ->required(),
                    ])
                    ->modalSubmitActionLabel('Importar')
                    ->action(function (array $data, ImportadorBarreras $importador): void {
                        $disco = Storage::disk('local');
                        $resultado = $importador->importar($disco->path($data['archivo']));
                        $disco->delete($data['archivo']);

                        $this->notificar($resultado);
                    }),
                Action::make('plantilla')
                    ->label('Descargar plantilla')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(fn (): StreamedResponse => response()->streamDownload(
                        function (): void {
                            $ruta = tempnam(sys_get_temp_dir(), 'barreras');
                            ImportadorBarreras::plantilla($ruta);
                            readfile($ruta);
                            unlink($ruta);
                        },
                        'plantilla-barreras.xlsx',
                        ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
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
     * @param  array{creadas: int, completadas: int, sin_cambios: int, errores: list<string>}  $resultado
     */
    private function notificar(array $resultado): void
    {
        $resumen = "{$resultado['creadas']} añadidas · {$resultado['completadas']} completadas · {$resultado['sin_cambios']} sin cambios";
        $errores = collect($resultado['errores']);

        if ($errores->isEmpty()) {
            Notification::make()->success()->title('Importación completada')->body($resumen)->send();

            return;
        }

        Notification::make()
            ->warning()
            ->title('Importación con errores')
            ->body($resumen.'. No importado:<br>'.$errores->take(10)->map(fn (string $error): string => e($error))->implode('<br>')
                .($errores->count() > 10 ? '<br>… y '.($errores->count() - 10).' más.' : ''))
            ->persistent()
            ->send();
    }
}
