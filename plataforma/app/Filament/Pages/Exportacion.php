<?php

namespace App\Filament\Pages;

use App\Models\AuditoriaAcceso;
use App\Models\Centro;
use App\Services\ExportacionEstudio;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Exportación CSV seudonimizada para el estudio (PRD §5.9 y §5.10).
 *
 * @property-read Schema $form
 */
class Exportacion extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static string|UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Exportar datos';

    protected static ?string $title = 'Exportar datos del estudio';

    protected static ?string $slug = 'exportacion';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'desde' => now()->subDays(29)->toDateString(),
            'hasta' => now()->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Periodo y alcance')
                    ->description('Los archivos son seudonimizados: el paciente aparece solo con su código. No incluyen teléfono, texto libre de barreras, notas ni intervenciones. Cada descarga queda registrada en la auditoría.')
                    ->columns(3)
                    ->schema([
                        DatePicker::make('desde')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->required()
                            ->maxDate(now()),
                        DatePicker::make('hasta')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->required()
                            ->afterOrEqual('desde')
                            ->maxDate(now()),
                        Select::make('centro_id')
                            ->label('Centro')
                            ->placeholder('Todos los centros')
                            ->options(fn (): array => Centro::query()->orderBy('nombre')->pluck('nombre', 'id')->all())
                            ->native(false),
                    ]),
                Section::make('Archivos')
                    ->columns(2)
                    ->schema([
                        Text::make('Resumen por paciente y medicamento: tomas resueltas, tomadas, no tomadas, sin registro, adherencia, fase y barreras más frecuentes.'),
                        Text::make('Detalle de tomas: una fila por toma programada con su estado, hora de registro, retraso, origen y barreras.'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->footer([
                    Actions::make([
                        Action::make('resumen')
                            ->label('Descargar resumen (CSV)')
                            ->icon(Heroicon::OutlinedTableCells)
                            ->action(fn (): StreamedResponse => $this->descargar('resumen')),
                        Action::make('detalle')
                            ->label('Descargar detalle de tomas (CSV)')
                            ->icon(Heroicon::OutlinedListBullet)
                            ->color('gray')
                            ->action(fn (): StreamedResponse => $this->descargar('detalle')),
                    ]),
                ]),
        ]);
    }

    public function descargar(string $tipo): StreamedResponse
    {
        $datos = $this->form->getState();
        $desde = CarbonImmutable::parse($datos['desde'])->startOfDay();
        $hasta = CarbonImmutable::parse($datos['hasta'])->endOfDay();
        $centroId = filled($datos['centro_id'] ?? null) ? (int) $datos['centro_id'] : null;

        AuditoriaAcceso::query()->create([
            'user_id' => auth()->id(),
            'paciente_id' => null,
            'accion' => 'exportar',
            'ip' => request()->ip(),
        ]);

        $exportacion = app(ExportacionEstudio::class);
        $nombre = sprintf('adhere-%s-%s_%s.csv', $tipo === 'resumen' ? 'resumen' : 'tomas', $desde->format('Ymd'), $hasta->format('Ymd'));

        return response()->streamDownload(function () use ($exportacion, $tipo, $desde, $hasta, $centroId): void {
            $salida = fopen('php://output', 'w');
            $filas = $tipo === 'resumen'
                ? $exportacion->resumen($desde, $hasta, $centroId)
                : $exportacion->detalleTomas($desde, $hasta, $centroId);

            $exportacion->escribirCsv($filas, $salida);
            fclose($salida);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
