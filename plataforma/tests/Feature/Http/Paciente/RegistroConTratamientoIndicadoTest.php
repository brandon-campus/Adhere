<?php

use App\Enums\TipoAlerta;
use App\Models\Alerta;
use App\Models\AvisoLegal;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\User;
use App\Services\TratamientoIndicado;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\withSession;

beforeEach(function () {
    $this->medico = User::factory()->medico()->create();
    $this->paciente = Paciente::factory()->pendiente()->for($this->medico, 'medico')->create(['codigo' => 'PAC-TGN-300']);
    $this->farmaco = Farmaco::factory()->create(['nombre_comercial' => '[DEMO] Indicadina']);
    $this->enfermedad = Enfermedad::factory()->create();

    app(TratamientoIndicado::class)->guardar($this->paciente, [$this->enfermedad->id], [[
        'farmaco_id' => $this->farmaco->id, 'cantidad' => 1, 'unidad' => 'comprimido',
        'horas' => ['08:00'], 'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido',
    ]]);

    $this->sesion = [
        'onboarding.consentimiento' => ['aviso_legal_id' => AvisoLegal::factory()->create()->id, 'aceptado_at' => now()->toDateTimeString()],
        'onboarding.perfil' => ['paciente_id' => $this->paciente->id, 'codigo' => $this->paciente->codigo, 'pin_hash' => Hash::make('1234'), 'telefono' => null, 'enfermedades' => [$this->enfermedad->id]],
    ];
});

/**
 * @return array<string, mixed>
 */
function registroConfirmando(array $tratamientos): array
{
    return ['vista' => 'completa', 'tamano_letra' => 16, 'tipo_notificacion' => 'toma', 'tratamientos' => $tratamientos];
}

it('shows the patient the treatment indicated by their doctor, schedule included', function () {
    withSession($this->sesion)->get(route('paciente.registro.configuracion'))
        ->assertOk()
        ->assertSee(__('Tu médico te ha indicado este tratamiento'))
        ->assertViewHas('precarga', fn ($precarga) => $precarga->sole()->pauta_propuesta['horas'] === ['08:00']);
});

it('does not alert the doctor when the patient accepts the indication as is', function () {
    withSession($this->sesion)->post(route('paciente.registro.configuracion.store'), registroConfirmando([[
        'farmaco_id' => $this->farmaco->id, 'cantidad' => 1, 'unidad' => 'comprimido',
        'horas' => ['08:00'], 'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido',
    ]]))->assertRedirect();

    expect(Alerta::query()->count())->toBe(0)
        ->and($this->paciente->tratamientos()->sole()->pautaVigente->horas)->toBe(['08:00']);
});

it('alerts the doctor with the details of what the patient changed', function () {
    $otro = Farmaco::factory()->create(['nombre_comercial' => '[DEMO] Añadidina']);

    withSession($this->sesion)->post(route('paciente.registro.configuracion.store'), registroConfirmando([
        ['farmaco_id' => $this->farmaco->id, 'cantidad' => 1, 'unidad' => 'comprimido', 'horas' => ['10:00'], 'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido'],
        ['farmaco_id' => $otro->id, 'cantidad' => 2, 'unidad' => 'comprimido', 'horas' => ['21:00'], 'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido'],
    ]))->assertRedirect();

    $alerta = Alerta::query()->sole();

    expect($alerta->tipo)->toBe(TipoAlerta::CambiosRegistro)
        ->and(collect($alerta->detalle['cambios'])->pluck('tipo', 'medicamento')->all())->toBe(['[DEMO] Indicadina' => 'modificado', '[DEMO] Añadidina' => 'anadido']);

    actingAs($this->medico)->get(route('clinico.alertas.index'))
        ->assertSee('[DEMO] Indicadina')
        ->assertSee('08:00')
        ->assertSee('10:00');

    actingAs($this->medico)->get(route('clinico.pacientes.show', $this->paciente))
        ->assertSee(__('Al registrarse cambió el tratamiento que le indicaste:'));
});

it('keeps the sign-up change alert when hourly alerts are recalculated', function () {
    withSession($this->sesion)->post(route('paciente.registro.configuracion.store'), registroConfirmando([
        ['farmaco_id' => $this->farmaco->id, 'cantidad' => 2, 'unidad' => 'comprimido', 'horas' => ['08:00'], 'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido'],
    ]));

    $this->artisan('alertas:generar')->assertSuccessful();

    expect(Alerta::query()->where('tipo', TipoAlerta::CambiosRegistro)->count())->toBe(1);
});

it('limits how many unavailable codes can be tried from one connection', function () {
    $consentimiento = ['onboarding.consentimiento' => ['aviso_legal_id' => 1, 'aceptado_at' => now()]];
    $intento = fn (string $codigo) => withSession($consentimiento)->post(route('paciente.registro.perfil.store'), [
        'codigo' => $codigo, 'pin' => '1234', 'pin_confirmation' => '1234', 'enfermedades' => [$this->enfermedad->id],
    ]);

    foreach (range(1, 10) as $n) {
        $intento(sprintf('PAC-TGN-%03d', 900 + $n))->assertSessionHasErrors('codigo');
    }

    // Pasado el límite por minuto de la ruta, sigue bloqueado 15 minutos, incluso con un código válido.
    $this->travel(2)->minutes();

    $intento('PAC-TGN-300')->assertSessionHasErrors(['codigo' => __('Demasiados intentos. Vuelve a intentarlo en :minutos minutos.', ['minutos' => 13])]);
});
