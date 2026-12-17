<?php

use App\Enums\EstadoToma;
use App\Enums\OrigenToma;
use App\Enums\TipoNotificacion;
use App\Models\Barrera;
use App\Models\Paciente;
use App\Models\Toma;
use App\Models\TomaBarrera;
use App\Models\Tratamiento;

beforeEach(function () {
    $this->travelTo('2026-12-17 17:00:00');
    $this->paciente = Paciente::factory()->create(['tipo_notificacion' => TipoNotificacion::Diaria]);
    $this->tratamiento = Tratamiento::factory()->for($this->paciente)->create(['inventario' => 10, 'cantidad' => 1]);
    $this->manana = Toma::factory()->sinRegistro()->for($this->tratamiento)->create(['programada_para' => '2026-12-17 09:00:00']);
    $this->tarde = Toma::factory()->for($this->tratamiento)->create(['programada_para' => '2026-12-17 15:00:00']);
    $this->noche = Toma::factory()->for($this->tratamiento)->create(['programada_para' => '2026-12-17 21:00:00']);
});

it('opens the list of the day from "register dose" only with the daily reminder', function () {
    $cliente = comoPaciente($this->paciente);
    $cliente->get(route('paciente.inicio'))->assertOk()->assertSee(route('paciente.registro-diario'), false);

    $this->paciente->update(['tipo_notificacion' => TipoNotificacion::Toma]);
    auth('paciente')->forgetUser();
    $cliente->get(route('paciente.inicio'))->assertOk()->assertDontSee(route('paciente.registro-diario'), false);
});

it('lists the doses of the day by moment', function () {
    $ayer = Toma::factory()->for($this->tratamiento)->create(['programada_para' => '2026-12-16 09:00:00']);

    comoPaciente($this->paciente)->get(route('paciente.registro-diario'))
        ->assertOk()
        ->assertSeeInOrder([
            __('Horas orientativas: si la tomaste a otra hora distinta, cuenta como tomada.'),
            'id="momento-manana"', "tomas[{$this->manana->id}][estado]",
            'id="momento-tarde"', "tomas[{$this->tarde->id}][estado]",
            'id="momento-noche"', "tomas[{$this->noche->id}][estado]",
            __('Finalizar el registro'),
        ], false)
        ->assertDontSee("tomas[{$ayer->id}]", false);
});

it('ticks every dose by default except the ones that are not due yet', function () {
    $html = comoPaciente($this->paciente)->get(route('paciente.registro-diario'))->assertOk()->content();

    // Estado inicial de Alpine, escrito con @js (JSON.parse con comillas escapadas).
    preg_match_all('/estado\\\\u0022:\\\\u0022(\w+)/', $html, $estados);

    expect($estados[1])->toBe(['tomada', 'tomada', 'pendiente']);
});

it('saves all the answers together and thanks the patient', function () {
    $barrera = Barrera::factory()->create(['recomendacion' => ['es' => 'Pon una alarma junto al desayuno.']]);

    comoPaciente($this->paciente)->followingRedirects()->post(route('paciente.registro-diario.store'), ['tomas' => [
        $this->manana->id => ['estado' => 'tomada', 'motivo' => ''],
        $this->tarde->id => ['estado' => 'no_tomada', 'motivo' => (string) $barrera->id],
        $this->noche->id => ['estado' => 'pendiente', 'motivo' => ''],
    ]])->assertOk()->assertSee('Gracias por contárnoslo.')->assertSee('Pon una alarma junto al desayuno.');

    expect($this->manana->fresh()->estado)->toBe(EstadoToma::Tomada)
        ->and($this->manana->fresh()->origen)->toBe(OrigenToma::RegistroDiario)
        ->and($this->tarde->fresh()->estado)->toBe(EstadoToma::NoTomada)
        ->and($this->tarde->reportesBarrera()->sole()->barrera_id)->toBe($barrera->id)
        ->and($this->noche->fresh()->estado)->toBe(EstadoToma::Pendiente)
        ->and($this->tratamiento->fresh()->inventario)->toBe(9);
});

it('records several doses of the same medication at once and ignores a second submission', function () {
    $datos = ['tomas' => [
        $this->manana->id => ['estado' => 'tomada'],
        $this->tarde->id => ['estado' => 'tomada'],
        $this->noche->id => ['estado' => 'no_tomada', 'motivo' => 'otra'],
    ]];

    $cliente = comoPaciente($this->paciente);
    $cliente->post(route('paciente.registro-diario.store'), $datos)->assertRedirect(route('paciente.registro-diario.resultado'));
    $cliente->post(route('paciente.registro-diario.store'), $datos)->assertSessionHas('aviso');

    expect($this->tratamiento->fresh()->inventario)->toBe(8)
        ->and(Toma::query()->where('estado', EstadoToma::Tomada)->count())->toBe(2)
        ->and(TomaBarrera::query()->sole()->barrera_id)->toBeNull();
});

it('saves nothing when a reason is missing or not offered', function (Closure $motivo) {
    comoPaciente($this->paciente)->post(route('paciente.registro-diario.store'), ['tomas' => [
        $this->manana->id => ['estado' => 'tomada'],
        $this->tarde->id => ['estado' => 'no_tomada', ...$motivo()],
    ]])->assertSessionHasErrors("tomas.{$this->tarde->id}.motivo");

    expect($this->manana->fresh()->estado)->toBe(EstadoToma::SinRegistro)
        ->and(TomaBarrera::query()->count())->toBe(0);
})->with([
    'missing' => [fn () => []],
    'empty' => [fn () => ['motivo' => '']],
    'inactive' => [fn () => ['motivo' => Barrera::factory()->create(['activa' => false])->id]],
]);

it('rejects doses of another patient', function () {
    $ajena = Toma::factory()->create(['programada_para' => '2026-12-17 09:00:00']);

    comoPaciente($this->paciente)->post(route('paciente.registro-diario.store'), ['tomas' => [
        $this->manana->id => ['estado' => 'tomada'],
        $ajena->id => ['estado' => 'tomada'],
    ]])->assertNotFound();

    expect($ajena->fresh()->estado)->toBe(EstadoToma::Pendiente)
        ->and($this->manana->fresh()->estado)->toBe(EstadoToma::SinRegistro);
});

it('goes back home when everything is already recorded', function () {
    Toma::query()->update(['estado' => EstadoToma::Tomada, 'registrada_en' => now()]);

    comoPaciente($this->paciente)->get(route('paciente.registro-diario'))->assertRedirect(route('paciente.inicio'));
});
