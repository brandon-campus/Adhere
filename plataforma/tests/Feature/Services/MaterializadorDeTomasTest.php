<?php

use App\Enums\EstadoToma;
use App\Models\Paciente;
use App\Models\Pauta;
use App\Models\Toma;
use App\Models\Tratamiento;
use App\Services\MaterializadorDeTomas;

it('creates one dose per time on each selected weekday', function () {
    $this->travelTo('2026-11-02 00:00:00'); // lunes
    $pauta = Pauta::factory()->create(['horas' => ['08:00', '20:00'], 'dias' => [1, 3], 'inicio' => '2026-11-02']);

    $creadas = app(MaterializadorDeTomas::class)->materializar($pauta, now(), now()->addDays(6)->endOfDay());

    expect($creadas)->toBe(4)
        ->and(Toma::query()->orderBy('programada_para')->pluck('programada_para')->map->format('D H:i')->all())
        ->toBe(['Mon 08:00', 'Mon 20:00', 'Wed 08:00', 'Wed 20:00']);
});

it('does not duplicate doses when it runs again', function () {
    $this->travelTo('2026-11-02 00:00:00');
    $pauta = Pauta::factory()->create(['inicio' => '2026-11-02']);
    $materializador = app(MaterializadorDeTomas::class);

    $materializador->materializar($pauta, now(), now()->addDays(2)->endOfDay());
    $segunda = $materializador->materializar($pauta, now(), now()->addDays(2)->endOfDay());

    expect($segunda)->toBe(0)->and(Toma::count())->toBe(3);
});

it('skips times that have already passed', function () {
    $this->travelTo('2026-11-02 12:00:00');
    $pauta = Pauta::factory()->create(['horas' => ['08:00', '20:00'], 'inicio' => '2026-11-02']);

    $creadas = app(MaterializadorDeTomas::class)->materializar($pauta, now(), now()->endOfDay());

    expect($creadas)->toBe(1);
});

it('stops at the end date of the schedule', function () {
    $this->travelTo('2026-11-02 00:00:00');
    $pauta = Pauta::factory()->create(['inicio' => '2026-11-02', 'fin' => '2026-11-03']);

    $creadas = app(MaterializadorDeTomas::class)->materializar($pauta, now(), now()->addDays(6)->endOfDay());

    expect($creadas)->toBe(2);
});

it('does not create doses for a replaced schedule', function () {
    $pauta = Pauta::factory()->reemplazada()->create();

    expect(app(MaterializadorDeTomas::class)->materializar($pauta, now(), now()->addDays(6)))->toBe(0);
});

it('only materialises schedules of active patients', function () {
    $this->travelTo('2026-11-02 00:00:00');
    Pauta::factory()->for(Tratamiento::factory()->for(Paciente::factory()))->create(['inicio' => '2026-11-02']);
    Pauta::factory()->for(Tratamiento::factory()->for(Paciente::factory()->inactivo()))->create(['inicio' => '2026-11-02']);

    $creadas = app(MaterializadorDeTomas::class)->materializarHorizonte();

    expect($creadas)->toBe(config('adhere.horizonte_tomas_dias') + 1);
});

it('marks overdue pending doses as without record', function () {
    $this->freezeTime();
    $vencida = Toma::factory()->create(['programada_para' => now()->subHours(4)]);
    $reciente = Toma::factory()->create(['programada_para' => now()->subHour()]);

    $cerradas = app(MaterializadorDeTomas::class)->cerrarVencidas();

    expect($cerradas)->toBe(1)
        ->and($vencida->fresh()->estado)->toBe(EstadoToma::SinRegistro)
        ->and($reciente->fresh()->estado)->toBe(EstadoToma::Pendiente);
});
