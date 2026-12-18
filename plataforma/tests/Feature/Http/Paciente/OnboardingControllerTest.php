<?php

use App\Enums\EstadoPaciente;
use App\Enums\EstadoToma;
use App\Enums\TipoDocumentoLegal;
use App\Models\AvisoLegal;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Tratamiento;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\withSession;

/**
 * Sesión con los pasos 1 y 2 ya completados (aviso legal y perfil).
 *
 * @return array<string, mixed>
 */
function sesionConPerfil(Paciente $paciente, Enfermedad $enfermedad): array
{
    return [
        'onboarding.consentimiento' => ['aviso_legal_id' => AvisoLegal::factory()->create()->id, 'aceptado_at' => now()->toDateTimeString()],
        'onboarding.perfil' => ['paciente_id' => $paciente->id, 'codigo' => $paciente->codigo, 'pin_hash' => Hash::make('1234'), 'telefono' => null, 'enfermedades' => [$enfermedad->id]],
    ];
}

/**
 * @return array<string, mixed>
 */
function configuracionValida(array $tratamiento = []): array
{
    return [
        'tamano_letra' => 16,
        'tipo_notificacion' => 'toma',
        'tratamientos' => [[
            'farmaco_id' => $tratamiento['farmaco_id'] ?? Farmaco::factory()->create()->id,
            'cantidad' => 1,
            'unidad' => 'comprimido',
            'horas' => ['08:00', '20:00'],
            'dias' => [1, 2, 3, 4, 5, 6, 7],
            'duracion_unidad' => 'indefinido',
            ...$tratamiento,
        ]],
    ];
}

it('shows the welcome screen to visitors', function () {
    get(route('paciente.bienvenida'))->assertOk()->assertSee(__('Registramos las tomas de tu medicación'));
});

it('requires ticking the consent box', function () {
    $politica = AvisoLegal::factory()->create();

    post(route('paciente.aviso-legal.store'), ['politica_id' => $politica->id])->assertSessionHasErrors('acepto');
});

it('stores the accepted legal notice version and moves on to the profile', function () {
    $aviso = AvisoLegal::factory()->create();

    post(route('paciente.aviso-legal.store'), ['acepto' => '1', 'politica_id' => $aviso->id])
        ->assertRedirect(route('paciente.registro.perfil'))
        ->assertSessionHas('onboarding.consentimiento.aviso_legal_id', $aviso->id);
});

it('shows the current legal notice and privacy policy, never the drafts', function () {
    $aviso = AvisoLegal::factory()->create(['tipo' => TipoDocumentoLegal::AvisoLegal, 'contenido' => ['es' => 'Texto del aviso']]);
    AvisoLegal::factory()->create(['contenido' => ['es' => 'Política publicada']]);
    AvisoLegal::factory()->create(['contenido' => ['es' => 'Política en borrador'], 'publicado_at' => null]);

    get(route('paciente.aviso-legal'))
        ->assertOk()
        ->assertSeeInOrder(['Texto del aviso', 'Política publicada', __('Desliza hasta el final del texto para poder aceptar.')])
        ->assertDontSee('Política en borrador');
});

it('asks to read again when another version was published meanwhile', function () {
    $leida = AvisoLegal::factory()->create(['publicado_at' => now()->subDay()]);
    AvisoLegal::factory()->create();

    post(route('paciente.aviso-legal.store'), ['acepto' => '1', 'politica_id' => $leida->id])
        ->assertSessionHasErrors('politica_id')
        ->assertSessionMissing('onboarding.consentimiento');
});

it('does not open the profile step without consent', function () {
    get(route('paciente.registro.perfil'))->assertRedirect(route('paciente.aviso-legal'));
});

it('never asks the server for the patient name', function () {
    Enfermedad::factory()->create();

    withSession(['onboarding.consentimiento' => ['aviso_legal_id' => 1, 'aceptado_at' => now()]])
        ->get(route('paciente.registro.perfil'))
        ->assertOk()
        ->assertSee(__('Se guarda solo en este dispositivo.'))
        ->assertDontSee('name="nombre"', false);
});

it('accepts a pending code and saves the profile in the session', function () {
    $paciente = Paciente::factory()->pendiente()->create(['codigo' => 'PAC-TGN-009']);
    $enfermedad = Enfermedad::factory()->create();

    withSession(['onboarding.consentimiento' => ['aviso_legal_id' => 1, 'aceptado_at' => now()]])
        ->post(route('paciente.registro.perfil.store'), [
            'codigo' => 'pac-tgn-009', 'pin' => '1234', 'pin_confirmation' => '1234', 'enfermedades' => [$enfermedad->id],
        ])
        ->assertRedirect(route('paciente.registro.configuracion'))
        ->assertSessionHas('onboarding.perfil.paciente_id', $paciente->id);
});

it('rejects codes that cannot be used', function (?string $estado, string $codigo, string $mensaje) {
    if ($estado !== null) {
        Paciente::factory()->state(['estado' => EstadoPaciente::from($estado)])->create(['codigo' => $codigo]);
    }

    withSession(['onboarding.consentimiento' => ['aviso_legal_id' => 1, 'aceptado_at' => now()]])
        ->post(route('paciente.registro.perfil.store'), [
            'codigo' => $codigo, 'pin' => '1234', 'pin_confirmation' => '1234', 'enfermedades' => [Enfermedad::factory()->create()->id],
        ])
        ->assertSessionHasErrors(['codigo' => __($mensaje)]);
})->with([
    'unknown' => [null, 'PAC-TGN-099', 'Este código no existe. Revísalo o pide uno nuevo a tu profesional sanitario.'],
    'already linked' => ['activo', 'PAC-TGN-001', 'Este código ya está en uso en otro móvil. Usa «Iniciar sesión» con tu PIN o pide un código nuevo.'],
    'deactivated' => ['inactivo', 'PAC-TGN-002', 'Este código está desactivado. Consulta con tu profesional sanitario.'],
    'wrong format' => [null, 'TGN001', 'El código tiene este formato: PAC-TGN-001.'],
]);

it('adds the diseases preloaded by the professional without asking the patient again', function () {
    $paciente = Paciente::factory()->pendiente()->create(['codigo' => 'PAC-TGN-009']);
    [$precargada, $elegida] = Enfermedad::factory()->count(2)->create();
    $paciente->enfermedades()->attach($precargada);

    withSession(['onboarding.consentimiento' => ['aviso_legal_id' => 1, 'aceptado_at' => now()]])
        ->post(route('paciente.registro.perfil.store'), [
            'codigo' => 'PAC-TGN-009', 'pin' => '1234', 'pin_confirmation' => '1234', 'enfermedades' => [$elegida->id],
        ])
        ->assertSessionHas('onboarding.perfil.enfermedades', [$elegida->id, $precargada->id]);
});

it('requires a disease when the professional did not preload any', function () {
    Paciente::factory()->pendiente()->create(['codigo' => 'PAC-TGN-010']);

    withSession(['onboarding.consentimiento' => ['aviso_legal_id' => 1, 'aceptado_at' => now()]])
        ->post(route('paciente.registro.perfil.store'), ['codigo' => 'PAC-TGN-010', 'pin' => '1234', 'pin_confirmation' => '1234'])
        ->assertSessionHasErrors(['enfermedades' => __('Selecciona al menos una enfermedad.')]);
});

it('rejects mismatched PINs and inactive diseases', function () {
    Paciente::factory()->pendiente()->create(['codigo' => 'PAC-TGN-009']);

    withSession(['onboarding.consentimiento' => ['aviso_legal_id' => 1, 'aceptado_at' => now()]])
        ->post(route('paciente.registro.perfil.store'), [
            'codigo' => 'PAC-TGN-009', 'pin' => '1234', 'pin_confirmation' => '4321', 'enfermedades' => [Enfermedad::factory()->inactiva()->create()->id],
        ])
        ->assertSessionHasErrors(['pin', 'enfermedades.0']);
});

it('preloads the medication prescribed by the professional', function () {
    $paciente = Paciente::factory()->pendiente()->create();
    $tratamiento = Tratamiento::factory()->for($paciente)->create();

    withSession(sesionConPerfil($paciente, Enfermedad::factory()->create()))
        ->get(route('paciente.registro.configuracion'))
        ->assertOk()
        ->assertViewHas('precarga', fn ($precarga) => $precarga->pluck('farmaco_id')->all() === [$tratamiento->farmaco_id]);
});

it('completes the registration, links the device and schedules the doses', function () {
    $this->travelTo('2026-11-10 07:00:00');
    $paciente = Paciente::factory()->pendiente()->create();
    $enfermedad = Enfermedad::factory()->create();
    Tratamiento::factory()->for($paciente)->create();

    $respuesta = withSession(sesionConPerfil($paciente, $enfermedad))
        ->post(route('paciente.registro.configuracion.store'), configuracionValida());

    $respuesta->assertRedirect(route('paciente.instalar'))->assertCookie(config('adhere.cookie_dispositivo'));
    $paciente->refresh();
    assertAuthenticatedAs($paciente, 'paciente');
    expect($paciente->estado)->toBe(EstadoPaciente::Activo)
        ->and(Hash::check('1234', $paciente->pin_hash))->toBeTrue()
        ->and($paciente->enfermedades->pluck('id')->all())->toBe([$enfermedad->id])
        ->and($paciente->consentimientos)->toHaveCount(1)
        ->and($paciente->tratamientos)->toHaveCount(1)
        ->and($paciente->tomas()->where('estado', EstadoToma::Pendiente)->count())->toBe(16);
});

it('creates a pending-review drug when the patient cannot find theirs', function () {
    $paciente = Paciente::factory()->pendiente()->create();

    withSession(sesionConPerfil($paciente, Enfermedad::factory()->create()))
        ->post(route('paciente.registro.configuracion.store'), configuracionValida(['farmaco_id' => null, 'nombre_libre' => 'Medicamento raro']))
        ->assertRedirect(route('paciente.instalar'));

    expect(Farmaco::query()->where('nombre_comercial', 'Medicamento raro')->value('pendiente_revision'))->toBeTrue();
});

it('sets the end date from the treatment duration', function () {
    $this->travelTo('2026-11-10 07:00:00');
    $paciente = Paciente::factory()->pendiente()->create();

    withSession(sesionConPerfil($paciente, Enfermedad::factory()->create()))
        ->post(route('paciente.registro.configuracion.store'), configuracionValida(['duracion_unidad' => 'dias', 'duracion_valor' => 3]));

    expect($paciente->tratamientos()->first()->pautaVigente->fin->toDateString())->toBe('2026-11-12');
});

it('rejects an invalid medication setup', function (array $cambios, string $campo) {
    $paciente = Paciente::factory()->pendiente()->create();

    withSession(sesionConPerfil($paciente, Enfermedad::factory()->create()))
        ->post(route('paciente.registro.configuracion.store'), array_replace_recursive(configuracionValida(), $cambios))
        ->assertSessionHasErrors($campo);

    expect($paciente->fresh()->estado)->toBe(EstadoPaciente::Pendiente);
})->with([
    'no medication' => [['tratamientos' => null], 'tratamientos'],
    'invalid time' => [['tratamientos' => [['horas' => ['25:00']]]], 'tratamientos.0.horas.0'],
    'missing duration' => [['tratamientos' => [['duracion_unidad' => 'semanas']]], 'tratamientos.0.duracion_valor'],
    'tiny font' => [['tamano_letra' => 12], 'tamano_letra'],
    'fortnightly reminder' => [['tipo_notificacion' => 'quincenal'], 'tipo_notificacion'],
]);

it('asks for the medication when the doctor did not indicate any, without a screen type', function () {
    $paciente = Paciente::factory()->pendiente()->create();

    withSession(sesionConPerfil($paciente, Enfermedad::factory()->create()))->get(route('paciente.registro.configuracion'))
        ->assertOk()
        ->assertSee(__('Añade tus medicamentos'))
        ->assertSee(__('Referencia orientativa para el aviso; no tiene que ser exacta.'))
        ->assertDontSee('name="vista"', false)
        ->assertDontSee('quincenal');
});

it('saves the names of the supplements and ignores the empty ones', function () {
    $paciente = Paciente::factory()->pendiente()->create();

    withSession(sesionConPerfil($paciente, Enfermedad::factory()->create()))
        ->post(route('paciente.registro.configuracion.store'), [...configuracionValida(), 'suplementos' => ['[DEMO] Vitamina', '', null]])
        ->assertSessionHasNoErrors();

    expect($paciente->suplementos()->get()->pluck('nombre')->all())->toBe(['[DEMO] Vitamina']);
});

it('does not link a code that someone else linked meanwhile', function () {
    $paciente = Paciente::factory()->pendiente()->create();
    $sesion = sesionConPerfil($paciente, Enfermedad::factory()->create());
    $paciente->update(['estado' => EstadoPaciente::Activo]);

    withSession($sesion)
        ->post(route('paciente.registro.configuracion.store'), configuracionValida())
        ->assertRedirect(route('paciente.registro.perfil'))
        ->assertSessionHasErrors('codigo');
});
