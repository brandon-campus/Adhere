<?php

use App\Enums\EstadoPaciente;
use App\Enums\EstadoToma;
use App\Enums\MenuBarrera;
use App\Enums\Profesion;
use App\Enums\TipoDocumentoLegal;
use App\Filament\Pages\Configuracion;
use App\Filament\Pages\Escritorio;
use App\Filament\Resources\AvisosLegales\Pages\CreateAvisoLegal;
use App\Filament\Resources\AvisosLegales\Pages\ListAvisosLegales;
use App\Filament\Resources\Barreras\Pages\CreateBarrera;
use App\Filament\Resources\Centros\Pages\CreateCentro;
use App\Filament\Resources\Contenidos\ContenidoResource;
use App\Filament\Resources\Contenidos\Pages\CreateContenido;
use App\Filament\Resources\Contenidos\Pages\ListContenidos;
use App\Filament\Resources\Farmacos\Pages\CreateFarmaco;
use App\Filament\Resources\Pacientes\Pages\CreatePaciente;
use App\Filament\Resources\Pacientes\Pages\ListPacientes;
use App\Filament\Resources\Profesionales\Pages\CreateProfesional;
use App\Filament\Resources\Profesionales\Pages\EditProfesional;
use App\Filament\Resources\Profesionales\Pages\ListProfesionales;
use App\Filament\Resources\SolicitudesEliminacion\Pages\ListSolicitudesEliminacion;
use App\Filament\Widgets\AdherenciaPorCentro;
use App\Filament\Widgets\AdherenciaSemanal;
use App\Filament\Widgets\BarrerasPorDimension;
use App\Filament\Widgets\FarmacosPendientes;
use App\Filament\Widgets\ResumenGeneral;
use App\Filament\Widgets\SolicitudesPendientes;
use App\Models\AuditoriaAcceso;
use App\Models\AvisoLegal;
use App\Models\Barrera;
use App\Models\Centro;
use App\Models\Contenido;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\SolicitudEliminacion;
use App\Models\Toma;
use App\Models\Tratamiento;
use App\Models\User;
use App\Services\Ajustes;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->superadmin()->create(['debe_cambiar_password' => false]);
});

it('only lets the superadmin into the administration', function () {
    $medico = User::factory()->medico()->for(Centro::factory())->create(['debe_cambiar_password' => false]);

    $this->actingAs($medico)->get('/admin')
        ->assertRedirect(route('clinico.pacientes.index'))
        ->assertSessionHas('estado');
    $this->actingAs($medico)->get('/admin/profesionales')->assertRedirect(route('clinico.pacientes.index'));

    $bloqueado = User::factory()->superadmin()->bloqueado()->create();
    $this->actingAs($bloqueado)->get('/admin')->assertForbidden();
    $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('Escritorio');
});

it('renders every administration page', function (string $ruta) {
    $centro = Centro::factory()->create();
    $medico = User::factory()->medico()->for($centro)->create();
    Paciente::factory()->for($centro)->for($medico, 'medico')->create();
    Farmaco::factory()->create(['pendiente_revision' => true]);
    SolicitudEliminacion::factory()->create();
    AvisoLegal::factory()->create();

    $this->actingAs($this->admin)->get($ruta)->assertOk();
})->with([
    '/admin', '/admin/centros', '/admin/centros/create', '/admin/profesionales', '/admin/profesionales/create',
    '/admin/pacientes', '/admin/pacientes/create', '/admin/farmacos', '/admin/farmacos/create', '/admin/enfermedades',
    '/admin/barreras', '/admin/barreras/create', '/admin/contenidos', '/admin/contenidos/create', '/admin/guias',
    '/admin/guias/create', '/admin/aviso-legal', '/admin/aviso-legal/create', '/admin/solicitudes-eliminacion',
    '/admin/auditoria', '/admin/configuracion', '/admin/exportacion',
]);

it('renders the dashboard widgets with data', function (string $widget) {
    $tratamiento = Tratamiento::factory()->create();
    Toma::factory()->for($tratamiento)->create(['estado' => EstadoToma::Tomada, 'programada_para' => now()->subDays(2)]);
    Toma::factory()->for($tratamiento)->create(['estado' => EstadoToma::SinRegistro, 'programada_para' => now()->subDays(3)]);

    $this->actingAs($this->admin);

    Livewire::test($widget)->assertOk();
})->with([ResumenGeneral::class, AdherenciaSemanal::class, BarrerasPorDimension::class, AdherenciaPorCentro::class, SolicitudesPendientes::class, FarmacosPendientes::class]);

it('creates a centre with an uppercase code', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateCentro::class)
        ->fillForm(['nombre' => '[DEMO] CAP Norte', 'codigo' => 'nor', 'activo' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Centro::query()->where('codigo', 'NOR')->exists())->toBeTrue();
});

it('creates a professional with a temporary password that must be changed', function () {
    $centro = Centro::factory()->create();
    $this->actingAs($this->admin);

    Livewire::test(CreateProfesional::class)
        ->fillForm(['name' => '[DEMO] Dra. Pérez', 'email' => 'perez@adhere.test', 'rol' => 'medico', 'profesion' => 'farmacia', 'centro_id' => $centro->id])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $usuario = User::query()->where('email', 'perez@adhere.test')->sole();
    expect($usuario->centro_id)->toBe($centro->id)
        ->and($usuario->profesion)->toBe(Profesion::Farmacia)
        ->and($usuario->esMedico())->toBeTrue()
        ->and($usuario->debe_cambiar_password)->toBeTrue()
        ->and(Hash::isHashed($usuario->password))->toBeTrue();
});

it('requires a centre and a profession for a doctor', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateProfesional::class)
        ->fillForm(['name' => '[DEMO] Sin centro', 'email' => 'sin@adhere.test', 'rol' => 'medico', 'centro_id' => null])
        ->call('create')
        ->assertHasFormErrors(['centro_id' => 'required', 'profesion' => 'required']);
});

it('clears the profession when a professional becomes superadmin', function () {
    $medico = User::factory()->medico()->create();
    $this->actingAs($this->admin);

    Livewire::test(EditProfesional::class, ['record' => $medico->getKey()])
        ->fillForm(['rol' => 'superadmin'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($medico->fresh()->profesion)->toBeNull();
});

it('blocks a professional but never the superadmin themself', function () {
    $medico = User::factory()->medico()->for(Centro::factory())->create();
    $this->actingAs($this->admin);

    Livewire::test(ListProfesionales::class)
        ->callAction(TestAction::make('bloquear')->table($medico))
        ->assertActionHidden(TestAction::make('bloquear')->table($this->admin));

    expect($medico->fresh()->estaBloqueado())->toBeTrue();
});

it('reassigns the patients of a professional who is removed', function () {
    $centro = Centro::factory()->create();
    $saliente = User::factory()->medico()->for($centro)->create();
    $relevo = User::factory()->medico()->for($centro)->create();
    $pacientes = Paciente::factory()->count(2)->for($centro)->for($saliente, 'medico')->create();
    $this->actingAs($this->admin);

    Livewire::test(ListProfesionales::class)
        ->callAction(TestAction::make('baja')->table($saliente), ['nuevo_medico_id' => $relevo->id]);

    expect($saliente->fresh()->trashed())->toBeTrue()
        ->and($pacientes->each->refresh()->pluck('medico_id')->unique()->all())->toBe([$relevo->id]);
});

it('creates a barrier and chooses where it is offered to the patient', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateBarrera::class)
        ->fillForm(['dimension_oms' => 'paciente', 'slug' => 'nueva', 'codigo' => '1.10', 'nombre' => '[DEMO] Nombre clínico', 'menu' => 'otro', 'activa' => true, 'texto' => ['es' => '[DEMO] Nueva']])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Barrera::query()->where('slug', 'nueva')->sole())
        ->menu->toBe(MenuBarrera::Otro)
        ->nombre->toBe('[DEMO] Nombre clínico');
});

it('stores only the filled translations of a drug', function () {
    $enfermedad = Enfermedad::factory()->create();
    $this->actingAs($this->admin);

    Livewire::test(CreateFarmaco::class)
        ->fillForm([
            'nombre_comercial' => '[DEMO] Enalapril',
            'principio_activo' => 'Enalapril',
            'concentracion' => '10 mg',
            'enfermedades' => [$enfermedad->id],
            'unidades' => ['comprimido'],
            'para_que_sirve' => ['es' => '[DEMO] Baja la tensión', 'ca' => '', 'en' => null],
            'activo' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $farmaco = Farmaco::query()->where('nombre_comercial', '[DEMO] Enalapril')->sole();
    expect($farmaco->getTranslations('para_que_sirve'))->toBe(['es' => '[DEMO] Baja la tensión'])
        ->and($farmaco->enfermedades->modelKeys())->toBe([$enfermedad->id]);
});

it('saves the general settings and validates the thresholds', function () {
    $this->actingAs($this->admin);

    Livewire::test(Configuracion::class)
        ->fillForm(['umbral_buena' => 70, 'umbral_mejorable' => 80])
        ->call('guardar')
        ->assertHasFormErrors(['umbral_buena']);

    Livewire::test(Configuracion::class)
        ->fillForm(['umbral_buena' => 90, 'umbral_mejorable' => 75, 'palabras_alarma' => ['me ahogo']])
        ->call('guardar')
        ->assertHasNoFormErrors();

    $ajustes = app(Ajustes::class);
    expect($ajustes->get('umbral_buena'))->toBe(90)
        ->and($ajustes->get('umbral_mejorable'))->toBe(75)
        ->and($ajustes->get('palabras_alarma'))->toBe(['me ahogo']);
});

it('generates a pending patient code for the chosen centre', function () {
    $centro = Centro::factory()->create(['codigo' => 'NOR']);
    $medico = User::factory()->medico()->for($centro)->create();
    $enfermedad = Enfermedad::factory()->create();
    $this->actingAs($this->admin);

    Livewire::test(CreatePaciente::class)
        ->fillForm(['centro_id' => $centro->id, 'medico_id' => $medico->id, 'enfermedades' => [$enfermedad->id]])
        ->call('create')
        ->assertHasNoFormErrors();

    $paciente = Paciente::query()->sole();
    expect($paciente->codigo)->toMatch('/^PAC-NOR-\d{3}$/')
        ->and($paciente->estado)->toBe(EstadoPaciente::Pendiente)
        ->and($paciente->enfermedades->modelKeys())->toBe([$enfermedad->id]);
});

it('deactivates a patient: unlinks the device and drops future pending doses', function () {
    $tratamiento = Tratamiento::factory()->create();
    $paciente = $tratamiento->paciente;
    $paciente->forceFill(['dispositivo_token_hash' => hash('sha256', 'x')])->save();
    $pasada = Toma::factory()->for($tratamiento)->create(['estado' => EstadoToma::Tomada, 'programada_para' => now()->subDay()]);
    $futura = Toma::factory()->for($tratamiento)->create(['programada_para' => now()->addDay()]);
    $this->actingAs($this->admin);

    Livewire::test(ListPacientes::class)
        ->callAction(TestAction::make('desactivar')->table($paciente));

    $paciente->refresh();
    expect($paciente->estado)->toBe(EstadoPaciente::Inactivo)
        ->and($paciente->dispositivo_token_hash)->toBeNull()
        ->and(Toma::query()->whereKey($pasada->id)->exists())->toBeTrue()
        ->and(Toma::query()->whereKey($futura->id)->exists())->toBeFalse();
});

it('deletes the patient data only after typing the code', function () {
    $solicitud = SolicitudEliminacion::factory()->create();
    $paciente = $solicitud->paciente;
    $this->actingAs($this->admin);

    Livewire::test(ListSolicitudesEliminacion::class)
        ->callAction(TestAction::make('eliminar')->table($solicitud), ['confirmacion' => 'otro'])
        ->assertHasFormErrors(['confirmacion']);

    expect(Paciente::query()->whereKey($paciente->id)->exists())->toBeTrue();

    Livewire::test(ListSolicitudesEliminacion::class)
        ->callAction(TestAction::make('eliminar')->table($solicitud), ['confirmacion' => $paciente->codigo]);

    $solicitud->refresh();
    expect(Paciente::query()->whereKey($paciente->id)->exists())->toBeFalse()
        ->and($solicitud->estado)->toBe('procesada')
        ->and($solicitud->codigo_paciente)->toBe($paciente->codigo)
        ->and($solicitud->procesada_por)->toBe($this->admin->id)
        ->and(AuditoriaAcceso::query()->where('accion', "eliminar_datos:{$paciente->codigo}")->exists())->toBeTrue();
});

it('publishes a legal notice version and locks it', function () {
    $borrador = AvisoLegal::factory()->create(['publicado_at' => null]);
    $this->actingAs($this->admin);

    Livewire::test(ListAvisosLegales::class)
        ->callAction(TestAction::make('publicar')->table($borrador));

    expect($borrador->fresh()->publicado_at)->not->toBeNull()
        ->and(AvisoLegal::vigente($borrador->tipo)->is($borrador))->toBeTrue();

    $this->get("/admin/aviso-legal/{$borrador->id}/edit")->assertForbidden();
});

it('does not publish a legal text that still has pending notes', function () {
    $borrador = AvisoLegal::factory()->create(['publicado_at' => null, 'contenido' => ['es' => 'Texto. [PENDIENTE: revisar]']]);
    $this->actingAs($this->admin);

    Livewire::test(ListAvisosLegales::class)
        ->callAction(TestAction::make('publicar')->table($borrador));

    expect($borrador->fresh()->publicado_at)->toBeNull();
});

it('creates a privacy policy and a legal notice with the same version', function () {
    AvisoLegal::factory()->create(['tipo' => TipoDocumentoLegal::AvisoLegal, 'version' => '2027-01']);
    $this->actingAs($this->admin);

    Livewire::test(CreateAvisoLegal::class)
        ->fillForm(['tipo' => 'privacidad', 'version' => '2027-01', 'contenido' => ['es' => 'Texto']])
        ->call('create')
        ->assertHasNoFormErrors();
    Livewire::test(CreateAvisoLegal::class)
        ->fillForm(['tipo' => 'privacidad', 'version' => '2027-01', 'contenido' => ['es' => 'Texto']])
        ->call('create')
        ->assertHasFormErrors(['version']);
});

it('shows the dashboard title', function () {
    $this->actingAs($this->admin);

    Livewire::test(Escritorio::class)->assertSee('Escritorio');
});

it('groups contents by disease and lists diseases without contents with a create link', function () {
    $conContenido = Enfermedad::factory()->create(['nombre' => ['es' => '[DEMO] Con contenido']]);
    $sinContenido = Enfermedad::factory()->create(['nombre' => ['es' => '[DEMO] Sin contenido']]);
    Contenido::factory()->for($conContenido)->create(['titulo' => ['es' => '[DEMO] Pregunta agrupada']]);

    $this->actingAs($this->admin);

    Livewire::test(ListContenidos::class)
        ->assertOk()
        ->assertSee('[DEMO] Con contenido')
        ->assertSee('[DEMO] Pregunta agrupada')
        ->assertSee('Sin contenidos todavía')
        ->assertSee(ContenidoResource::getUrl('create', ['enfermedad' => $conContenido->id]), escape: false)
        ->assertSee(ContenidoResource::getUrl('create', ['enfermedad' => $sinContenido->id]), escape: false);
});

it('preselects the disease when creating a content from its group', function () {
    $enfermedad = Enfermedad::factory()->create();

    $this->actingAs($this->admin)
        ->get(ContenidoResource::getUrl('create', ['enfermedad' => $enfermedad->id]))
        ->assertOk();

    Livewire::withQueryParams(['enfermedad' => $enfermedad->id])
        ->test(CreateContenido::class)
        ->assertSchemaStateSet(['enfermedad_id' => $enfermedad->id]);
});
