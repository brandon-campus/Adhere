<?php

namespace App\Filament\Resources\AvisosLegales;

use App\Filament\Resources\AvisosLegales\Pages\CreateAvisoLegal;
use App\Filament\Resources\AvisosLegales\Pages\EditAvisoLegal;
use App\Filament\Resources\AvisosLegales\Pages\ListAvisosLegales;
use App\Filament\Support\Traducible;
use App\Models\AvisoLegal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class AvisoLegalResource extends Resource
{
    protected static ?string $model = AvisoLegal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Privacidad y legal';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'versión del aviso legal';

    protected static ?string $pluralModelLabel = 'aviso legal';

    protected static ?string $navigationLabel = 'Aviso legal';

    protected static ?string $slug = 'aviso-legal';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Versión')
                ->description('Los borradores se pueden editar. Al publicar una versión pasa a ser la vigente: los pacientes nuevos la aceptan al registrarse y deja de poder modificarse.')
                ->schema([
                    TextInput::make('version')
                        ->label('Versión')
                        ->placeholder('2026-11')
                        ->required()
                        ->maxLength(30)
                        ->unique(ignoreRecord: true),
                    Traducible::pestanas(fn (string $idioma, bool $principal): array => [
                        MarkdownEditor::make("contenido.{$idioma}")
                            ->label('Texto')
                            ->required($principal)
                            ->toolbarButtons([['bold', 'italic', 'link'], ['heading'], ['bulletList', 'orderedList'], ['undo', 'redo']]),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('version')
                    ->label('Versión')
                    ->weight('medium')
                    ->searchable(),
                TextColumn::make('estado')
                    ->state(fn (AvisoLegal $record): string => match (true) {
                        $record->publicado_at === null => 'Borrador',
                        $record->is(AvisoLegal::vigente()) => 'Vigente',
                        default => 'Histórica',
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Vigente' => 'success',
                        'Borrador' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('publicado_at')
                    ->label('Publicada')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('consentimientos_count')
                    ->label('Aceptaciones')
                    ->counts('consentimientos')
                    ->alignCenter(),
            ])
            ->defaultSort(fn ($query) => $query->orderByRaw('publicado_at IS NULL DESC')->orderByDesc('publicado_at'))
            ->recordActions([
                Action::make('publicar')
                    ->label('Publicar')
                    ->icon(Heroicon::OutlinedMegaphone)
                    ->color('success')
                    ->visible(fn (AvisoLegal $record): bool => $record->publicado_at === null)
                    ->requiresConfirmation()
                    ->modalDescription('Pasará a ser la versión vigente y ya no se podrá editar. Los pacientes registrados conservan la versión que aceptaron.')
                    ->action(fn (AvisoLegal $record) => $record->update(['publicado_at' => now()]))
                    ->successNotificationTitle('Versión publicada'),
                Action::make('nuevaVersion')
                    ->label('Nueva versión desde esta')
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->color('gray')
                    ->visible(fn (AvisoLegal $record): bool => $record->publicado_at !== null)
                    ->action(function (AvisoLegal $record): void {
                        $copia = AvisoLegal::query()->create([
                            'version' => 'borrador-'.now()->format('YmdHis'),
                            'contenido' => $record->getTranslations('contenido'),
                        ]);

                        redirect(self::getUrl('edit', ['record' => $copia]));
                    }),
                EditAction::make()
                    ->visible(fn (AvisoLegal $record): bool => $record->publicado_at === null),
                DeleteAction::make()
                    ->visible(fn (AvisoLegal $record): bool => $record->publicado_at === null),
            ]);
    }

    public static function canEdit(Model $record): bool
    {
        return $record->publicado_at === null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAvisosLegales::route('/'),
            'create' => CreateAvisoLegal::route('/create'),
            'edit' => EditAvisoLegal::route('/{record}/edit'),
        ];
    }
}
