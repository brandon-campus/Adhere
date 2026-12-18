<?php

namespace App\Filament\Pages;

use App\Models\Configuracion as ConfiguracionGuardada;
use App\Services\Ajustes;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Configuración general (PRD §5.10): sobrescribe los valores de config/adhere.php.
 *
 * @property-read Schema $form
 */
class Configuracion extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Configuración general';

    protected static ?string $title = 'Configuración general';

    protected static ?string $slug = 'configuracion';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(Ajustes $ajustes): void
    {
        $this->form->fill($ajustes->todos());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Semáforo de adherencia')
                    ->description('Cambia los colores del panel clínico y de la app del paciente en cuanto se guardan.')
                    ->icon(Heroicon::OutlinedSignal)
                    ->columns(3)
                    ->schema([
                        $this->numero('umbral_buena', 'Óptima desde (%)', 1, 100)
                            ->gt('umbral_mejorable')
                            ->validationMessages(['gt' => 'Debe ser mayor que el umbral de «Moderada».']),
                        $this->numero('umbral_mejorable', 'Moderada desde (%)', 0, 99)
                            ->helperText(fn (Get $get): string => 'Por debajo: Baja. Entre ambos: Moderada. Desde '.($get('umbral_buena') ?? '—').' %: Óptima.'),
                        $this->numero('periodo_adherencia_dias', 'Periodo de cálculo (días)', 7, 365),
                        $this->numero('puntos_tendencia', 'Puntos para marcar tendencia', 1, 50)
                            ->helperText('Diferencia con el periodo anterior para indicar Mejora o Empeora.'),
                        $this->numero('dias_fase_iniciacion', 'Duración de la fase de iniciación (días)', 1, 730),
                    ]),
                Grid::make(2)->schema([
                    Section::make('Registro de tomas')
                        ->icon(Heroicon::OutlinedClock)
                        ->schema([
                            $this->numero('ventana_duplicados_minutos', 'Ventana de duplicados (minutos)', 1, 720)
                                ->helperText('Si se registra otra toma del mismo medicamento en este margen, se pide confirmación.'),
                            $this->numero('horas_hasta_sin_registro', 'Horas hasta «sin registro»', 1, 48)
                                ->helperText('Una toma sin respuesta pasa a «sin registro» tras estas horas.'),
                        ]),
                    Section::make('Alertas')
                        ->icon(Heroicon::OutlinedBellAlert)
                        ->schema([
                            $this->numero('dias_sin_registro_alerta', 'Días sin registrar para alertar', 1, 60)
                                ->helperText('Sin efecto por ahora: las alertas automáticas están desactivadas.'),
                            $this->numero('dias_aviso_inventario', 'Aviso de inventario bajo (días restantes)', 1, 60),
                        ]),
                    Section::make('Privacidad')
                        ->icon(Heroicon::OutlinedLockClosed)
                        ->schema([
                            $this->numero('retencion_meses', 'Plazo de conservación (meses)', 1, 120)
                                ->helperText('Solo informativo: la app no borra datos automáticamente.'),
                            TextInput::make('hoja_informacion_url')
                                ->label('Hoja de Información al Participante (enlace al PDF)')
                                ->helperText('El paciente ve el botón de descarga solo si hay un enlace.')
                                ->url()
                                ->nullable(),
                            Toggle::make('telefono_habilitado')
                                ->label('Pedir teléfono al paciente')
                                ->helperText('Se guarda cifrado. Desactivado por defecto.'),
                        ]),
                    Section::make('Comparación en el Inicio del paciente')
                        ->description('«Otras personas con medicación similar». Es una cifra fija: la app no la calcula.')
                        ->icon(Heroicon::OutlinedUsers)
                        ->schema([
                            $this->numero('adherencia_otras_personas', 'Porcentaje que se muestra', 0, 100)
                                ->helperText('Con 0 no se muestra.'),
                            TextInput::make('fuente_otras_personas')
                                ->label('Fuente del dato')
                                ->helperText('Se muestra debajo del porcentaje, igual en todos los idiomas.')
                                ->maxLength(200)
                                ->nullable(),
                        ]),
                    Section::make('Ayuda y soporte')
                        ->icon(Heroicon::OutlinedLifebuoy)
                        ->schema([
                            TextInput::make('email_soporte')
                                ->label('Correo de soporte')
                                ->email()
                                ->required(),
                            TextInput::make('video_tutorial_url')
                                ->label('Vídeo tutorial (YouTube)')
                                ->url()
                                ->nullable(),
                        ]),
                ]),
                Section::make('Asistente: señales de alarma')
                    ->description('Si el mensaje del paciente contiene alguna de estas expresiones, se le deriva a urgencias sin consultar al modelo de IA.')
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->schema([
                        TagsInput::make('palabras_alarma')
                            ->hiddenLabel()
                            ->placeholder('Añadir expresión y pulsar Intro')
                            ->required(),
                        Textarea::make('mensaje_alarma')
                            ->label('Mensaje que ve el paciente')
                            ->helperText('Se muestra con un botón «Llamar al 112». Si se deja vacío, se usa el texto por defecto, traducido al idioma del paciente. Si se escribe aquí, se muestra tal cual en todos los idiomas.')
                            ->rows(3)
                            ->maxLength(500)
                            ->nullable(),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('guardar')
                ->footer([
                    Actions::make([
                        Action::make('guardar')
                            ->label('Guardar cambios')
                            ->submit('guardar')
                            ->keyBindings(['mod+s']),
                        Action::make('restaurar')
                            ->label('Restaurar valores por defecto')
                            ->color('gray')
                            ->requiresConfirmation()
                            ->modalDescription('Se descartan los valores guardados y se vuelve a los de config/adhere.php.')
                            ->action(fn () => $this->restaurar()),
                    ]),
                ]),
        ]);
    }

    public function guardar(Ajustes $ajustes): void
    {
        $datos = $this->form->getState();

        foreach (array_keys(config('adhere.ajustes')) as $clave) {
            if (! array_key_exists($clave, $datos)) {
                continue;
            }

            $valor = $datos[$clave];

            if (blank($valor) && ! is_bool($valor)) {
                ConfiguracionGuardada::query()->whereKey($clave)->delete();

                continue;
            }

            $ajustes->set($clave, is_numeric($valor) && ! is_bool($valor) ? (int) $valor : $valor);
        }

        $ajustes->olvidar();

        Notification::make()->success()->title('Configuración guardada')->send();
    }

    public function restaurar(): void
    {
        ConfiguracionGuardada::query()->get()->each->delete();

        $this->form->fill(app(Ajustes::class)->todos());

        Notification::make()->success()->title('Valores por defecto restaurados')->send();
    }

    private function numero(string $clave, string $etiqueta, int $minimo, int $maximo): TextInput
    {
        return TextInput::make($clave)
            ->label($etiqueta)
            ->integer()
            ->minValue($minimo)
            ->maxValue($maximo)
            ->required();
    }
}
