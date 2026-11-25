<?php

namespace App\Filament\Resources\Guias;

use App\Filament\Resources\Guias\Pages\CreateGuia;
use App\Filament\Resources\Guias\Pages\EditGuia;
use App\Filament\Resources\Guias\Pages\ListGuias;
use App\Filament\Support\Traducible;
use App\Models\Guia;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class GuiaResource extends Resource
{
    protected static ?string $model = Guia::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Biblioteca clínica';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Guías del asistente';

    protected static ?string $modelLabel = 'guía';

    protected static ?string $pluralModelLabel = 'guías del asistente';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Guía oficial')
                ->description('El asistente responde solo con información de las guías activas y de la ficha de los fármacos del paciente.')
                ->columns(2)
                ->schema([
                    TextInput::make('titulo')
                        ->label('Título')
                        ->required()
                        ->maxLength(255),
                    Select::make('idioma')
                        ->options(Traducible::NOMBRES)
                        ->default('es')
                        ->required()
                        ->native(false),
                    FileUpload::make('archivo')
                        ->label('Documento PDF')
                        ->disk('local')
                        ->directory('guias')
                        ->acceptedFileTypes(['application/pdf'])
                        ->maxSize(20480)
                        ->preserveFilenames()
                        ->downloadable()
                        ->required()
                        ->columnSpanFull(),
                    Toggle::make('activa')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('titulo')
                    ->label('Título')
                    ->searchable()
                    ->weight('medium')
                    ->description(fn (Guia $record): string => basename($record->archivo)),
                TextColumn::make('idioma')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => Traducible::NOMBRES[$state] ?? $state),
                TextColumn::make('indexada_at')
                    ->label('Indexación')
                    ->badge()
                    ->state(fn (Guia $record): string => $record->indexada_at ? 'Indexada '.$record->indexada_at->format('d/m/Y') : 'Pendiente')
                    ->color(fn (Guia $record): string => $record->indexada_at ? 'success' : 'warning')
                    ->tooltip(fn (Guia $record): ?string => $record->indexada_at ? null : 'La indexación para el asistente se activa con el módulo del asistente.'),
                TextColumn::make('fragmentos_count')
                    ->label('Fragmentos')
                    ->counts('fragmentos')
                    ->alignCenter(),
                ToggleColumn::make('activa'),
                TextColumn::make('created_at')
                    ->label('Subida')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('idioma')->options(Traducible::NOMBRES),
            ])
            ->recordActions([
                Action::make('descargar')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->visible(fn (Guia $record): bool => Storage::disk('local')->exists($record->archivo))
                    ->action(fn (Guia $record): StreamedResponse => Storage::disk('local')->download($record->archivo)),
                EditAction::make(),
                DeleteAction::make()
                    ->after(fn (Guia $record) => Storage::disk('local')->delete($record->archivo)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGuias::route('/'),
            'create' => CreateGuia::route('/create'),
            'edit' => EditGuia::route('/{record}/edit'),
        ];
    }
}
