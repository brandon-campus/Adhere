<?php

use App\Enums\EstadoToma;
use App\Enums\MenuBarrera;
use App\Models\Barrera;
use App\Models\Paciente;
use App\Models\Toma;
use App\Models\TomaBarrera;
use App\Models\Tratamiento;

it('records a taken dose and deducts it from the inventory', function () {
    $this->freezeSecond();
    $tratamiento = Tratamiento::factory()->create(['inventario' => 10]);
    $toma = Toma::factory()->for($tratamiento)->create(['programada_para' => now()->subMinutes(5)]);

    comoPaciente($tratamiento->paciente)->post(route('paciente.tomas.tomada', $toma))
        ->assertRedirect(route('paciente.inicio'))
        ->assertSessionHas('estado');

    $toma->refresh();
    expect($toma->estado)->toBe(EstadoToma::Tomada)
        ->and($toma->registrada_en->equalTo(now()))->toBeTrue()
        ->and($toma->registrada_por_id)->toBe($tratamiento->paciente_id)
        ->and($tratamiento->fresh()->inventario)->toBe(9);
});

it('asks for confirmation when the same medication was taken minutes ago', function () {
    $this->travelTo('2026-11-10 10:00:00');
    $tratamiento = Tratamiento::factory()->create();
    Toma::factory()->tomada()->for($tratamiento)->create(['programada_para' => now()->subHours(2), 'registrada_en' => now()->subMinutes(10)]);
    $toma = Toma::factory()->for($tratamiento)->create(['programada_para' => now()->addMinutes(30)]);
    $cliente = comoPaciente($tratamiento->paciente);

    $cliente->post(route('paciente.tomas.tomada', $toma))
        ->assertSessionHas('duplicado.toma', $toma->id)
        ->assertSessionHas('duplicado.aviso');
    expect($toma->fresh()->estado)->toBe(EstadoToma::Pendiente);

    $cliente->post(route('paciente.tomas.tomada', $toma), ['confirmar' => '1']);
    expect($toma->fresh()->estado)->toBe(EstadoToma::Tomada);
});

it('does not ask for confirmation outside the duplicate window', function () {
    $this->freezeTime();
    $tratamiento = Tratamiento::factory()->create();
    Toma::factory()->tomada()->for($tratamiento)->create(['programada_para' => now()->subHours(2), 'registrada_en' => now()->subMinutes(45)]);
    $toma = Toma::factory()->for($tratamiento)->create(['programada_para' => now()]);

    comoPaciente($tratamiento->paciente)->post(route('paciente.tomas.tomada', $toma))->assertSessionMissing('duplicado');

    expect($toma->fresh()->estado)->toBe(EstadoToma::Tomada);
});

it('asks for confirmation before registering a dose that is already taken', function () {
    $toma = Toma::factory()->tomada()->create();

    comoPaciente($toma->tratamiento->paciente)->post(route('paciente.tomas.tomada', $toma))
        ->assertSessionHas('duplicado.toma', $toma->id);

    expect(Toma::query()->count())->toBe(1);
});

it('registers a dose of today long before its time (the warning is only shown in the app)', function () {
    $this->travelTo('2026-11-10 10:00:00');
    $toma = Toma::factory()->create(['programada_para' => '2026-11-10 22:00:00']);

    comoPaciente($toma->tratamiento->paciente)->post(route('paciente.tomas.tomada', $toma))
        ->assertSessionHas('estado');

    expect($toma->fresh()->estado)->toBe(EstadoToma::Tomada);
});

it('refuses to register a dose of another day', function () {
    $this->travelTo('2026-11-10 10:00:00');
    $toma = Toma::factory()->create(['programada_para' => '2026-11-11 08:00:00']);

    comoPaciente($toma->tratamiento->paciente)->post(route('paciente.tomas.tomada', $toma))
        ->assertSessionHas('aviso', __('Esta toma es de otro día.'));

    expect($toma->fresh()->estado)->toBe(EstadoToma::Pendiente);
});

it('registers the next dose of another day only after the patient confirms it', function () {
    $this->travelTo('2026-11-10 22:00:00');
    $toma = Toma::factory()->create(['programada_para' => '2026-11-11 09:00:00']);
    $despues = Toma::factory()->for($toma->tratamiento)->create(['programada_para' => '2026-11-12 09:00:00']);
    $cliente = comoPaciente($toma->tratamiento->paciente);

    $cliente->get(route('paciente.inicio'))->assertSee(__('Próxima toma'))->assertSee(__('mañana a las :hora', ['hora' => '09:00']));

    $cliente->post(route('paciente.tomas.tomada', $despues), ['adelantada' => 1])->assertSessionHas('aviso', __('Esta toma es de otro día.'));
    $cliente->post(route('paciente.tomas.tomada', $toma), ['adelantada' => 1])->assertSessionHas('estado');

    expect($toma->fresh()->estado)->toBe(EstadoToma::Tomada)
        ->and($despues->fresh()->estado)->toBe(EstadoToma::Pendiente);
});

it('lets a patient register a late dose that was left without record', function () {
    $toma = Toma::factory()->sinRegistro()->create(['programada_para' => now()->subDay()]);

    comoPaciente($toma->tratamiento->paciente)->post(route('paciente.tomas.tomada', $toma));

    expect($toma->fresh()->estado)->toBe(EstadoToma::Tomada);
});

it('hides other patients doses', function (string $metodo, string $ruta) {
    $toma = Toma::factory()->create(['programada_para' => now()]);

    comoPaciente(Paciente::factory()->create())->{$metodo}(route($ruta, $toma))->assertNotFound();

    expect($toma->fresh()->estado)->toBe(EstadoToma::Pendiente);
})->with([
    'mark as taken' => ['post', 'paciente.tomas.tomada'],
    'open barriers' => ['get', 'paciente.tomas.barreras'],
    'save barriers' => ['post', 'paciente.tomas.barreras.store'],
]);

it('offers the main reasons, with the secondary ones under "other reason"', function () {
    $paciente = Paciente::factory()->create();
    $toma = Toma::factory()->for(Tratamiento::factory()->for($paciente))->create(['programada_para' => now()]);
    $secundaria = Barrera::factory()->create(['menu' => MenuBarrera::Otro, 'orden' => 1]);
    $principal = Barrera::factory()->create(['orden' => 2]);
    $soloClasificacion = Barrera::factory()->create(['menu' => null]);
    $inactiva = Barrera::factory()->create(['activa' => false]);

    comoPaciente($paciente)->get(route('paciente.tomas.barreras', $toma))
        ->assertOk()
        ->assertSeeInOrder([$principal->texto, __('Otro motivo'), $secundaria->texto, __('Otra cosa distinta'), __('Cuéntaselo al asistente')])
        ->assertDontSee($soloClasificacion->texto)
        ->assertDontSee($inactiva->texto);
});

it('records the chosen reason when the dose was not taken', function () {
    $toma = Toma::factory()->create(['programada_para' => now()]);
    $olvido = Barrera::factory()->create();

    comoPaciente($toma->tratamiento->paciente)
        ->post(route('paciente.tomas.barreras.store', $toma), ['motivo' => $olvido->id])
        ->assertRedirect(route('paciente.tomas.barreras.resultado', $toma));

    expect($toma->fresh()->estado)->toBe(EstadoToma::NoTomada)
        ->and($toma->reportesBarrera()->sole()->barrera_id)->toBe($olvido->id);
});

it('records something else without a catalogue barrier', function () {
    $toma = Toma::factory()->create(['programada_para' => now()]);

    comoPaciente($toma->tratamiento->paciente)
        ->post(route('paciente.tomas.barreras.store', $toma), ['motivo' => 'otra'])
        ->assertRedirect(route('paciente.tomas.barreras.resultado', $toma));

    expect($toma->fresh()->estado)->toBe(EstadoToma::NoTomada)
        ->and($toma->reportesBarrera()->sole()->barrera_id)->toBeNull();
});

it('rejects a missing reason or one that is not offered', function (Closure $motivo) {
    $toma = Toma::factory()->create(['programada_para' => now()]);

    comoPaciente($toma->tratamiento->paciente)
        ->post(route('paciente.tomas.barreras.store', $toma), ['motivo' => $motivo()])
        ->assertSessionHasErrors('motivo');

    expect(TomaBarrera::count())->toBe(0)
        ->and($toma->fresh()->estado)->toBe(EstadoToma::Pendiente);
})->with([
    'missing' => [fn () => null],
    'several' => [fn () => Barrera::factory()->count(2)->create()->modelKeys()],
    'inactive' => [fn () => Barrera::factory()->create(['activa' => false])->id],
    'classification only' => [fn () => Barrera::factory()->create(['menu' => null])->id],
]);

it('thanks the patient, shows the recommendation and offers the assistant', function () {
    $toma = Toma::factory()->noTomada()->create();
    $barrera = Barrera::factory()->create(['recomendacion' => ['es' => 'Pon una alarma junto al desayuno.']]);
    TomaBarrera::factory()->for($toma)->for($barrera)->create();

    comoPaciente($toma->tratamiento->paciente)->get(route('paciente.tomas.barreras.resultado', $toma))
        ->assertOk()
        ->assertSee('Gracias por contárnoslo.')
        ->assertSee('Pon una alarma junto al desayuno.')
        ->assertSee(__('Qué hacer si olvidé una dosis'))
        ->assertSee(route('paciente.asistente'), false)
        ->assertDontSee('Tu profesional sanitario podrá ver');
});
