<?php

use App\Models\AvisoLegal;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Pauta;
use App\Models\Toma;
use App\Models\Tratamiento;
use App\Services\ConversionPautasAMomentos;
use App\Services\RegistroDeTomas;
use App\Services\TratamientoIndicado;
use App\Support\Momentos;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\withSession;

/**
 * Registra a un paciente pendiente con una pauta 1-0-0,5 indicada por su profesional,
 * eligiendo él las horas de mañana y noche.
 */
function registrarConPautaPorMomentos(array $horas = ['manana' => '08:30', 'noche' => '22:15']): Paciente
{
    $paciente = Paciente::factory()->pendiente()->create();
    $farmaco = Farmaco::factory()->create();
    $enfermedad = Enfermedad::factory()->create();
    $momentos = ['manana' => 1, 'tarde' => 0, 'noche' => 0.5];

    app(TratamientoIndicado::class)->guardar($paciente, [$enfermedad->id], [[
        'farmaco_id' => $farmaco->id, 'unidad' => 'comprimido', 'momentos' => $momentos,
        'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido',
    ]]);

    withSession([
        'onboarding.consentimiento' => ['aviso_legal_id' => AvisoLegal::factory()->create()->id, 'aceptado_at' => now()->toDateTimeString()],
        'onboarding.perfil' => ['paciente_id' => $paciente->id, 'codigo' => $paciente->codigo, 'pin_hash' => Hash::make('1234'), 'telefono' => null, 'enfermedades' => [$enfermedad->id]],
    ])->post(route('paciente.registro.configuracion.store'), [
        'tamano_letra' => 16, 'tipo_notificacion' => 'toma',
        'tratamientos' => [[
            'farmaco_id' => $farmaco->id, 'unidad' => 'comprimido', 'momentos' => $momentos, 'horas_momentos' => $horas,
            'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido',
        ]],
    ])->assertSessionHasNoErrors()->assertRedirect();

    // El registro deja sesión y dispositivo propios: se limpian para que la prueba siga como con comoPaciente().
    test()->flushSession();
    app('auth')->forgetGuards();

    return $paciente->fresh();
}

it('generates the doses at the times chosen by the patient, with the units of each moment', function () {
    $this->travelTo('2026-11-10 07:00:00');

    $tratamiento = registrarConPautaPorMomentos()->tratamientos()->sole();
    $hoy = $tratamiento->tomas()->whereDate('programada_para', '2026-11-10')->orderBy('programada_para')->get();

    expect($tratamiento->pautaVigente->momentos)->toEqual([
        'manana' => ['cantidad' => 1, 'hora' => '08:30'],
        'noche' => ['cantidad' => 0.5, 'hora' => '22:15'],
    ])
        ->and($tratamiento->pautaVigente->corta())->toBe('1-0-0,5')
        ->and($hoy->map(fn (Toma $t): string => $t->programada_para->format('H:i'))->all())->toBe(['08:30', '22:15'])
        ->and($hoy->map(fn (Toma $t): float => $t->unidades())->all())->toBe([1.0, 0.5])
        ->and($hoy->last()->dosis())->toBe('0,5 comprimidos');
});

it('rejects the same time for two moments and a moment with dose but no time', function () {
    $this->travelTo('2026-11-10 07:00:00');
    $paciente = Paciente::factory()->pendiente()->create();
    $farmaco = Farmaco::factory()->create();
    $enfermedad = Enfermedad::factory()->create();
    $sesion = [
        'onboarding.consentimiento' => ['aviso_legal_id' => AvisoLegal::factory()->create()->id, 'aceptado_at' => now()->toDateTimeString()],
        'onboarding.perfil' => ['paciente_id' => $paciente->id, 'codigo' => $paciente->codigo, 'pin_hash' => Hash::make('1234'), 'telefono' => null, 'enfermedades' => [$enfermedad->id]],
    ];
    $enviar = fn (array $horas) => withSession($sesion)->post(route('paciente.registro.configuracion.store'), [
        'tamano_letra' => 16, 'tipo_notificacion' => 'toma',
        'tratamientos' => [[
            'farmaco_id' => $farmaco->id, 'unidad' => 'comprimido', 'momentos' => ['manana' => 1, 'tarde' => 0, 'noche' => 1], 'horas_momentos' => $horas,
            'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido',
        ]],
    ]);

    $enviar(['manana' => '09:00', 'noche' => '09:00'])->assertSessionHasErrors('tratamientos.0.horas_momentos');
    $enviar(['manana' => '09:00'])->assertSessionHasErrors('tratamientos.0.horas_momentos');

    expect($paciente->tratamientos()->count())->toBe(0);
});

it('lets the patient change the time of each moment while keeping the doctor units', function () {
    $this->travelTo('2026-11-10 07:00:00');
    $paciente = registrarConPautaPorMomentos();
    $tratamiento = $paciente->tratamientos()->sole();

    comoPaciente($paciente)->put(route('paciente.tratamientos.pauta', $tratamiento), [
        'horas_momentos' => ['manana' => '07:45', 'noche' => '23:00'],
        'dias' => [1, 2, 3, 4, 5, 6, 7],
        'duracion_unidad' => 'indefinido',
    ])->assertSessionHasNoErrors()->assertRedirect(route('paciente.tratamiento', ['t' => $tratamiento->id]));

    $pauta = $tratamiento->fresh()->pautaVigente;
    $futuras = $tratamiento->tomas()->where('programada_para', '>', now())->whereDate('programada_para', '2026-11-11')->orderBy('programada_para')->get();

    expect($pauta->momentos)->toEqual(['manana' => ['cantidad' => 1, 'hora' => '07:45'], 'noche' => ['cantidad' => 0.5, 'hora' => '23:00']])
        ->and($futuras->map(fn (Toma $t): string => $t->programada_para->format('H:i').' x'.$t->unidades())->all())->toBe(['07:45 x1', '23:00 x0.5']);
});

it('does not accept free hours for a schedule indicated by moments', function () {
    $tratamiento = Tratamiento::factory()->create();
    Pauta::factory()->for($tratamiento)->create(['horas' => ['09:00'], 'momentos' => ['manana' => ['cantidad' => 1, 'hora' => '09:00']]]);

    comoPaciente($tratamiento->paciente)->put(route('paciente.tratamientos.pauta', $tratamiento), [
        'horas' => ['10:00'], 'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido',
    ])->assertSessionHasErrors(['horas', 'horas_momentos']);

    expect($tratamiento->pautas()->count())->toBe(1);
});

it('keeps the free hours for a medication the patient configures without the doctor', function () {
    $this->travelTo('2026-11-10 07:00:00');
    $paciente = Paciente::factory()->pendiente()->create();
    $farmaco = Farmaco::factory()->create();
    $enfermedad = Enfermedad::factory()->create();

    withSession([
        'onboarding.consentimiento' => ['aviso_legal_id' => AvisoLegal::factory()->create()->id, 'aceptado_at' => now()->toDateTimeString()],
        'onboarding.perfil' => ['paciente_id' => $paciente->id, 'codigo' => $paciente->codigo, 'pin_hash' => Hash::make('1234'), 'telefono' => null, 'enfermedades' => [$enfermedad->id]],
    ])->post(route('paciente.registro.configuracion.store'), [
        'tamano_letra' => 16, 'tipo_notificacion' => 'toma',
        'tratamientos' => [['farmaco_id' => $farmaco->id, 'cantidad' => 2, 'unidad' => 'comprimido', 'horas' => ['10:00', '11:30'], 'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido']],
    ])->assertSessionHasNoErrors();

    $pauta = $paciente->tratamientos()->sole()->pautaVigente;

    expect($pauta->momentos)->toBeNull()
        ->and($pauta->horas)->toBe(['10:00', '11:30'])
        ->and($pauta->corta())->toBe('4-0-0');
});

it('discounts the units of each dose from the stock', function () {
    $this->travelTo('2026-11-10 07:00:00');
    $paciente = registrarConPautaPorMomentos(['manana' => '08:30', 'noche' => '22:15']);
    $tratamiento = $paciente->tratamientos()->sole();
    $tratamiento->update(['inventario' => 10]);
    $noche = $tratamiento->tomas()->where('programada_para', '2026-11-10 22:15:00')->sole();
    $this->travelTo('2026-11-10 22:20:00');

    app(RegistroDeTomas::class)->marcarTomada($noche, $paciente);

    // 0,5 comprimidos: el inventario se guarda en unidades enteras y descuenta 1.
    expect($tratamiento->fresh()->inventario)->toBe(9);
});

it('classifies each time into morning, afternoon or night', function (string $hora, string $momento) {
    expect(Momentos::deHora($hora))->toBe($momento);
})->with([
    ['00:00', 'manana'], ['12:59', 'manana'], ['13:00', 'tarde'], ['19:59', 'tarde'], ['20:00', 'noche'], ['23:59', 'noche'],
]);

it('migrates an existing hourly schedule to moments without touching its doses', function () {
    $tratamiento = Tratamiento::factory()->create(['cantidad' => 1.5]);
    $pauta = Pauta::factory()->for($tratamiento)->create(['horas' => ['08:00', '14:00', '21:00']]);
    Toma::factory()->count(3)->for($tratamiento)->sequence(
        ['programada_para' => today()->setTime(8, 0)],
        ['programada_para' => today()->setTime(14, 0)],
        ['programada_para' => today()->setTime(21, 0)],
    )->create(['pauta_id' => $pauta->id]);

    $resultado = app(ConversionPautasAMomentos::class)->convertirTodo();

    expect($resultado['pautas'])->toBe(1)
        ->and($pauta->fresh()->momentos)->toEqual([
            'manana' => ['cantidad' => 1.5, 'hora' => '08:00'],
            'tarde' => ['cantidad' => 1.5, 'hora' => '14:00'],
            'noche' => ['cantidad' => 1.5, 'hora' => '21:00'],
        ])
        ->and($pauta->fresh()->corta())->toBe('1,5-1,5-1,5')
        ->and($tratamiento->tomas()->count())->toBe(3);
});

it('leaves hourly a schedule with two times in the same moment, but still shows its short form', function () {
    $tratamiento = Tratamiento::factory()->create(['cantidad' => 1]);
    $pauta = Pauta::factory()->for($tratamiento)->create(['horas' => ['08:00', '11:00', '21:00']]);

    app(ConversionPautasAMomentos::class)->convertirTodo();

    expect($pauta->fresh()->momentos)->toBeNull()
        ->and($pauta->fresh()->corta())->toBe('2-0-1');
});

it('migrates a doctor proposal from hours to units per moment', function () {
    $tratamiento = Tratamiento::factory()->create([
        'cantidad' => 1,
        'pauta_propuesta' => ['horas' => ['08:00', '20:00'], 'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido', 'duracion_valor' => null],
    ]);

    app(ConversionPautasAMomentos::class)->convertirTodo();

    expect($tratamiento->fresh()->pauta_propuesta)->toEqual([
        'momentos' => ['manana' => 1, 'tarde' => 0, 'noche' => 1],
        'dias' => [1, 2, 3, 4, 5, 6, 7],
        'duracion_unidad' => 'indefinido',
        'duracion_valor' => null,
    ]);
});

it('shows the patient the doctor schedule and one time per moment in the Treatment screen', function () {
    $tratamiento = Tratamiento::factory()->create();
    Pauta::factory()->for($tratamiento)->create([
        'horas' => ['09:00', '21:00'],
        'momentos' => ['manana' => ['cantidad' => 1, 'hora' => '09:00'], 'noche' => ['cantidad' => 0.5, 'hora' => '21:00']],
    ]);

    comoPaciente($tratamiento->paciente)->get(route('paciente.tratamiento'))
        ->assertOk()
        ->assertDontSee('1-0-0,5')
        ->assertSeeInOrder([__('Mi pauta'), __('Mañana').': 1 comprimido', __('Noche').': 0,5 comprimidos', 'cada 12 h'])
        ->assertSee(__('¿A qué hora la tomas?'))
        ->assertSee('name="horas_momentos[manana]"', false)
        ->assertSee('name="horas_momentos[noche]"', false)
        ->assertDontSee('name="horas_momentos[tarde]"', false);
});
