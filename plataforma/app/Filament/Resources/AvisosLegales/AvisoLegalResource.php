<?php

namespace App\Filament\Resources\AvisosLegales;

use App\Enums\TipoDocumentoLegal;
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
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class AvisoLegalResource extends Resource
{
    protected static ?string $model = AvisoLegal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Privacidad y legal';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'texto legal';

    protected static ?string $pluralModelLabel = 'aviso legal y privacidad';

    protected static ?string $navigationLabel = 'Aviso legal y privacidad';

    protected static ?string $slug = 'aviso-legal';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Versión')
                ->description('Los borradores se pueden editar. Al publicar una versión pasa a ser la vigente y deja de poder modificarse. Si es la política de privacidad, la tienen que aceptar los pacientes nuevos y también los ya registrados.')
                ->schema([
                    Select::make('tipo')
                        ->label('Documento')
                        ->options(self::tipos())
                        ->required()
                        ->live(),
                    TextInput::make('version')
                        ->label('Versión')
                        ->placeholder('2026-11')
                        ->required()
                        ->maxLength(30)
                        ->unique(ignoreRecord: true, modifyRuleUsing: function (Unique $rule, Get $get): Unique {
                            $tipo = $get('tipo');

                            return $rule->where('tipo', $tipo instanceof TipoDocumentoLegal ? $tipo->value : $tipo);
                        }),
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
                TextColumn::make('tipo')
                    ->label('Documento')
                    ->formatStateUsing(fn (TipoDocumentoLegal $state): string => $state->etiqueta())
                    ->sortable(),
                TextColumn::make('version')
                    ->label('Versión')
                    ->weight('medium')
                    ->searchable(),
                TextColumn::make('estado')
                    ->state(fn (AvisoLegal $record): string => match (true) {
                        $record->publicado_at === null => 'Borrador',
                        $record->is(AvisoLegal::vigente($record->tipo)) => 'Vigente',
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
            ->filters([
                SelectFilter::make('tipo')->label('Documento')->options(self::tipos()),
            ])
            ->defaultSort(fn ($query) => $query->orderByRaw('publicado_at IS NULL DESC')->orderByDesc('publicado_at'))
            ->recordActions([
                Action::make('publicar')
                    ->label('Publicar')
                    ->icon(Heroicon::OutlinedMegaphone)
                    ->color('success')
                    ->visible(fn (AvisoLegal $record): bool => $record->publicado_at === null)
                    ->requiresConfirmation()
                    ->modalDescription(fn (AvisoLegal $record): string => $record->tipo === TipoDocumentoLegal::Privacidad
                        ? 'Pasará a ser la versión vigente y ya no se podrá editar. Todos los pacientes registrados tendrán que leerla y aceptarla para seguir usando la app.'
                        : 'Pasará a ser la versión vigente y ya no se podrá editar. Los pacientes la verán al registrarse y en su perfil.')
                    ->action(function (AvisoLegal $record, Action $action): void {
                        if ($record->tienePendientes()) {
                            Notification::make()
                                ->danger()
                                ->title('No se puede publicar todavía')
                                ->body('El texto tiene notas «[PENDIENTE: …]». Resuélvelas y bórralas antes de publicarlo.')
                                ->send();

                            $action->cancel();
                        }

                        $record->update(['publicado_at' => now()]);
                    })
                    ->successNotificationTitle('Versión publicada'),
                Action::make('nuevaVersion')
                    ->label('Nueva versión desde esta')
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->color('gray')
                    ->visible(fn (AvisoLegal $record): bool => $record->publicado_at !== null)
                    ->action(function (AvisoLegal $record): void {
                        $copia = AvisoLegal::query()->create([
                            'tipo' => $record->tipo,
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

    /**
     * @return array<string, string>
     */
    private static function tipos(): array
    {
        return collect(TipoDocumentoLegal::cases())
            ->mapWithKeys(fn (TipoDocumentoLegal $tipo): array => [$tipo->value => $tipo->etiqueta()])
            ->all();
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
