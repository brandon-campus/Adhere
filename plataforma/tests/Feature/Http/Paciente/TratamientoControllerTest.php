<?php

use App\Enums\EstadoToma;
use App\Enums\OrigenToma;
use App\Models\Paciente;
use App\Models\Pauta;
use App\Models\Suplemento;
use App\Models\Toma;
use App\Models\Tratamiento;

it('shows the selected medication with its information', function () {
    $paciente = Paciente::factory()->create();
    [$primero, $segundo] = Tratamiento::factory()->count(2)->for($paciente)->has(Pauta::factory())->create();

    comoPaciente($paciente)->get(route('paciente.tratamiento', ['t' => $segundo->id]))
        ->assertOk()
        ->assertSee($segundo->farmaco->nombre_comercial)
        ->assertSee($segundo->farmaco->para_que_sirve)
        ->assertSee(__(':actual de :total', ['actual' => 2, 'total' => 2]));
});

it('shows the dose and the frequency in "my schedule"', function (array $horas, ?array $momentos, array $dias, string $frecuencia) {
    $paciente = Paciente::factory()->create();
    Tratamiento::factory()->for($paciente)->has(Pauta::factory()->state(['horas' => $horas, 'momentos' => $momentos, 'dias' => $dias]))->create(['cantidad' => 2, 'unidad' => 'comprimido']);

    comoPaciente($paciente)->get(route('paciente.tratamiento'))
        ->assertSeeInOrder([__('Modificar horario de las tomas'), __('Mi pauta'), '2 comprimidos', $frecuencia]);
})->with([
    'once a day' => [['09:00'], null, [1, 2, 3, 4, 5, 6, 7], 'cada 24 h'],
    'morning and night' => [['09:00', '21:00'], ['manana' => ['cantidad' => 2, 'hora' => '09:00'], 'noche' => ['cantidad' => 2, 'hora' => '21:00']], [1, 2, 3, 4, 5, 6, 7], 'cada 12 h'],
    'three moments' => [['09:00', '15:00', '21:00'], ['manana' => ['cantidad' => 2, 'hora' => '09:00'], 'tarde' => ['cantidad' => 2, 'hora' => '15:00'], 'noche' => ['cantidad' => 2, 'hora' => '21:00']], [1, 2, 3, 4, 5, 6, 7], 'cada 8 h'],
    'morning and afternoon are not 12 hours apart' => [['09:00', '15:00'], ['manana' => ['cantidad' => 2, 'hora' => '09:00'], 'tarde' => ['cantidad' => 2, 'hora' => '15:00']], [1, 2, 3, 4, 5, 6, 7], '2 veces al día'],
    'free times close together' => [['08:00', '11:00'], null, [1, 2, 3, 4, 5, 6, 7], '2 veces al día'],
    'some days only' => [['09:00'], null, [1, 3, 5], '1 vez al día'],
]);

it('adds and removes supplements by name', function () {
    $paciente = Paciente::factory()->create();
    $tratamiento = Tratamiento::factory()->for($paciente)->has(Pauta::factory())->create();
    $cliente = comoPaciente($paciente);

    $cliente->post(route('paciente.suplementos.store'), ['nombre' => ''])->assertSessionHasErrors('nombre');
    $cliente->post(route('paciente.suplementos.store'), ['nombre' => '[DEMO] Omega', 't' => $tratamiento->id])
        ->assertRedirect(route('paciente.tratamiento', ['t' => $tratamiento->id]));
    $cliente->get(route('paciente.tratamiento'))->assertSee('[DEMO] Omega');

    $suplemento = $paciente->suplementos()->sole();
    $cliente->delete(route('paciente.suplementos.destroy', $suplemento))->assertRedirect(route('paciente.tratamiento'));

    expect($paciente->suplementos()->count())->toBe(0);
});

it('does not remove the supplement of another patient', function () {
    $ajeno = Suplemento::factory()->create();

    comoPaciente(Paciente::factory()->create())->delete(route('paciente.suplementos.destroy', $ajeno))->assertNotFound();

    expect($ajeno->fresh())->not->toBeNull();
});

it('updates the stock of the patient own medication', function () {
    $tratamiento = Tratamiento::factory()->create(['inventario' => null]);

    comoPaciente($tratamiento->paciente)
        ->put(route('paciente.tratamientos.inventario', $tratamiento), ['inventario' => 28])
        ->assertRedirect(route('paciente.tratamiento', ['t' => $tratamiento->id]));

    expect($tratamiento->fresh()->inventario)->toBe(28);
});

it('changes the schedule, keeps the old one as history and regenerates future doses', function () {
    $this->travelTo('2026-11-12 07:00:00');
    $tratamiento = Tratamiento::factory()->create();
    $anterior = Pauta::factory()->for($tratamiento)->create(['horas' => ['09:00'], 'inicio' => '2026-11-01']);
    $pasada = Toma::factory()->tomada()->for($tratamiento)->create(['programada_para' => '2026-11-11 09:00:00', 'pauta_id' => $anterior->id]);
    $futura = Toma::factory()->for($tratamiento)->create(['programada_para' => '2026-11-12 09:00:00', 'pauta_id' => $anterior->id]);

    comoPaciente($tratamiento->paciente)->put(route('paciente.tratamientos.pauta', $tratamiento), [
        'horas' => ['08:00', '20:00'], 'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido',
    ])->assertRedirect(route('paciente.tratamiento', ['t' => $tratamiento->id]));

    expect($anterior->fresh()->reemplazada_at)->not->toBeNull()
        ->and($tratamiento->pautaVigente()->first()->horas)->toBe(['08:00', '20:00'])
        ->and(Toma::find($pasada->id))->not->toBeNull()
        ->and(Toma::find($futura->id))->toBeNull()
        ->and($tratamiento->tomas()->where('programada_para', '2026-11-12 20:00:00')->exists())->toBeTrue();
});

it('changes only the times: the days and the end date stay as they were', function () {
    $this->travelTo('2026-11-12 07:00:00');
    $tratamiento = Tratamiento::factory()->create();
    Pauta::factory()->for($tratamiento)->create([
        'horas' => ['09:00'], 'dias' => [1, 3, 5], 'inicio' => '2026-11-01', 'fin' => '2026-11-30', 'duracion_valor' => 30, 'duracion_unidad' => 'dias',
    ]);

    comoPaciente($tratamiento->paciente)->put(route('paciente.tratamientos.pauta', $tratamiento), [
        'horas' => ['10:00'], 'dias' => [1, 2, 3, 4, 5, 6, 7], 'duracion_unidad' => 'indefinido',
    ])->assertSessionHasNoErrors();

    expect($tratamiento->fresh()->pautaVigente)
        ->horas->toBe(['10:00'])
        ->dias->toBe([1, 3, 5])
        ->duracion_valor->toBe(30)
        ->and($tratamiento->fresh()->pautaVigente->fin->toDateString())->toBe('2026-11-30');
});

it('rejects an invalid schedule', function () {
    $tratamiento = Tratamiento::factory()->has(Pauta::factory())->create();

    comoPaciente($tratamiento->paciente)
        ->put(route('paciente.tratamientos.pauta', $tratamiento), ['horas' => []])
        ->assertSessionHasErrors('horas');
});

it('hides other patients medication', function (string $metodo, string $ruta, array $datos) {
    $ajeno = Tratamiento::factory()->has(Pauta::factory())->create(['inventario' => 5]);

    comoPaciente(Paciente::factory()->create())->{$metodo}(route($ruta, $ajeno), $datos)->assertNotFound();

    expect($ajeno->fresh()->inventario)->toBe(5);
})->with([
    'stock' => ['put', 'paciente.tratamientos.inventario', ['inventario' => 99]],
    'schedule' => ['put', 'paciente.tratamientos.pauta', ['horas' => ['10:00'], 'dias' => [1], 'duracion_unidad' => 'indefinido']],
]);

it('records a missed dose late and returns to the treatment tab', function () {
    $toma = Toma::factory()->sinRegistro()->create(['programada_para' => now()->subDay()]);

    comoPaciente($toma->tratamiento->paciente)
        ->post(route('paciente.tomas.tomada', $toma), ['volver' => 'tratamiento'])
        ->assertRedirect(route('paciente.tratamiento', ['t' => $toma->tratamiento_id]));

    expect($toma->fresh())->estado->toBe(EstadoToma::Tomada)->origen->toBe(OrigenToma::Tardia);
});
