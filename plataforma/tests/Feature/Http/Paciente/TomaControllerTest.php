<?php

use App\Enums\EstadoToma;
use App\Enums\Vista;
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
    $this->freezeTime();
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

it('shows every barrier in the full view', function () {
    $toma = Toma::factory()->create(['programada_para' => now()]);
    $barreras = Barrera::factory()->count(8)->create();

    comoPaciente($toma->tratamiento->paciente)->get(route('paciente.tomas.barreras', $toma))
        ->assertOk()
        ->assertSee($barreras->last()->texto)
        ->assertSee(__('Otro motivo'));
});

it('shows at most six large options and no free text in the simple view', function () {
    $paciente = Paciente::factory()->create(['vista' => Vista::Simple]);
    $toma = Toma::factory()->for(Tratamiento::factory()->for($paciente))->create(['programada_para' => now()]);
    $simples = Barrera::factory()->count(7)->sequence(fn ($s) => ['orden' => $s->index])->create(['en_vista_simple' => true]);
    $soloCompleta = Barrera::factory()->create(['en_vista_simple' => false]);

    comoPaciente($paciente)->get(route('paciente.tomas.barreras', $toma))
        ->assertOk()
        ->assertSee($simples[5]->texto)
        ->assertDontSee($simples[6]->texto)
        ->assertDontSee($soloCompleta->texto)
        ->assertDontSee(__('Otro motivo'));
});

it('records the barriers and an encrypted free-text reason when the dose was not taken', function () {
    $toma = Toma::factory()->create(['programada_para' => now()]);
    [$olvido, $receta] = Barrera::factory()->count(2)->create();

    comoPaciente($toma->tratamiento->paciente)
        ->post(route('paciente.tomas.barreras.store', $toma), ['barreras' => [$olvido->id, $receta->id], 'otro' => 'Estaba de viaje'])
        ->assertRedirect(route('paciente.tomas.barreras.resultado', $toma));

    expect($toma->fresh()->estado)->toBe(EstadoToma::NoTomada)
        ->and($toma->reportesBarrera()->whereNotNull('barrera_id')->pluck('barrera_id')->sort()->values()->all())->toBe([$olvido->id, $receta->id])
        ->and($toma->reportesBarrera()->whereNull('barrera_id')->first()->texto_libre)->toBe('Estaba de viaje')
        ->and(DB::table('toma_barrera')->whereNull('barrera_id')->value('texto_libre'))->not->toBe('Estaba de viaje');
});

it('requires at least one reason', function () {
    $toma = Toma::factory()->create(['programada_para' => now()]);

    comoPaciente($toma->tratamiento->paciente)
        ->post(route('paciente.tomas.barreras.store', $toma), [])
        ->assertSessionHasErrors('barreras');

    expect(TomaBarrera::count())->toBe(0);
});

it('shows the recommendation for each reported barrier', function () {
    $toma = Toma::factory()->noTomada()->create();
    $barrera = Barrera::factory()->create(['recomendacion' => ['es' => 'Pon una alarma junto al desayuno.']]);
    TomaBarrera::factory()->for($toma)->for($barrera)->create();

    comoPaciente($toma->tratamiento->paciente)->get(route('paciente.tomas.barreras.resultado', $toma))
        ->assertOk()
        ->assertSee('Pon una alarma junto al desayuno.')
        ->assertSee(__('Qué hacer si olvidé una dosis'));
});
