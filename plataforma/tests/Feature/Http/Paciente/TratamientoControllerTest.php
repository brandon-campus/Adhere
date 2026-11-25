<?php

use App\Enums\EstadoToma;
use App\Enums\OrigenToma;
use App\Enums\Vista;
use App\Models\Paciente;
use App\Models\Pauta;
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

it('hides the extra drug sections in the simple view', function () {
    $paciente = Paciente::factory()->create(['vista' => Vista::Simple]);
    Tratamiento::factory()->for($paciente)->has(Pauta::factory())->create();

    comoPaciente($paciente)->get(route('paciente.tratamiento'))
        ->assertSee('data-vista="simple"', false)
        ->assertSee('solo-completa', false);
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

it('rejects an invalid schedule', function () {
    $tratamiento = Tratamiento::factory()->has(Pauta::factory())->create();

    comoPaciente($tratamiento->paciente)
        ->put(route('paciente.tratamientos.pauta', $tratamiento), ['horas' => [], 'dias' => [8], 'duracion_unidad' => 'semanas'])
        ->assertSessionHasErrors(['horas', 'dias.0', 'duracion_valor']);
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
