<?php

use App\Enums\NivelAdherencia;
use App\Models\Toma;
use App\Models\Tratamiento;
use App\Services\AdherenciaService;
use App\Services\Ajustes;

it('divides taken doses by resolved doses and ignores pending ones', function () {
    $this->freezeTime();
    $tratamiento = Tratamiento::factory()->create();
    Toma::factory()->count(3)->tomada()->for($tratamiento)->sequence(fn ($s) => ['programada_para' => now()->subDays($s->index + 1)])->create();
    Toma::factory()->noTomada()->for($tratamiento)->create(['programada_para' => now()->subDays(5)]);
    Toma::factory()->for($tratamiento)->create(['programada_para' => now()->subHour()]);

    expect(app(AdherenciaService::class)->porcentaje($tratamiento))->toBe(75);
});

it('counts doses without a record as not taken', function () {
    $this->freezeTime();
    $tratamiento = Tratamiento::factory()->create();
    Toma::factory()->tomada()->for($tratamiento)->create(['programada_para' => now()->subDays(2)]);
    Toma::factory()->sinRegistro()->for($tratamiento)->create(['programada_para' => now()->subDays(3)]);

    expect(app(AdherenciaService::class)->porcentaje($tratamiento))->toBe(50);
});

it('ignores doses outside the configured period', function () {
    $this->freezeTime();
    $tratamiento = Tratamiento::factory()->create();
    Toma::factory()->tomada()->for($tratamiento)->create(['programada_para' => now()->subDays(2)]);
    Toma::factory()->noTomada()->for($tratamiento)->create(['programada_para' => now()->subDays(45)]);

    expect(app(AdherenciaService::class)->porcentaje($tratamiento))->toBe(100);
});

it('returns null when there are no resolved doses', function () {
    $tratamiento = Tratamiento::factory()->create();

    expect(app(AdherenciaService::class)->porcentaje($tratamiento))->toBeNull();
});

it('summarises several treatments in one query', function () {
    $this->freezeTime();
    [$a, $b] = Tratamiento::factory()->count(2)->create();
    Toma::factory()->tomada()->for($a)->create(['programada_para' => now()->subDay()]);
    Toma::factory()->noTomada()->for($b)->create(['programada_para' => now()->subDay()]);
    $servicio = app(AdherenciaService::class);
    [$desde, $hasta] = $servicio->periodoActual();

    DB::enableQueryLog();
    $resumen = $servicio->porTratamiento([$a->id, $b->id], $desde, $hasta);

    expect(DB::getQueryLog())->toHaveCount(1)
        ->and($resumen[$a->id]['nivel'])->toBe(NivelAdherencia::Buena)
        ->and($resumen[$b->id]['nivel'])->toBe(NivelAdherencia::Critica);
});

it('maps percentages to traffic-light levels with the default thresholds', function (?int $porcentaje, NivelAdherencia $esperado) {
    expect(app(AdherenciaService::class)->nivel($porcentaje))->toBe($esperado);
})->with([
    'exactly 90 is good' => [90, NivelAdherencia::Buena],
    '89 needs improvement' => [89, NivelAdherencia::Mejorable],
    'exactly 80 needs improvement' => [80, NivelAdherencia::Mejorable],
    '79 is critical' => [79, NivelAdherencia::Critica],
    'no data' => [null, NivelAdherencia::SinDatos],
]);

it('uses thresholds saved by the superadmin', function () {
    app(Ajustes::class)->set('umbral_buena', 95);

    expect(app(AdherenciaService::class)->nivel(92))->toBe(NivelAdherencia::Mejorable);
});

it('rates the patient with the worst level among their treatments', function () {
    $estado = app(AdherenciaService::class)->estadoPaciente([NivelAdherencia::Buena, NivelAdherencia::Critica, NivelAdherencia::Mejorable]);

    expect($estado)->toBe(NivelAdherencia::Critica);
});

it('reports the trend against the previous period', function (?int $actual, ?int $anterior, string $esperada) {
    expect(app(AdherenciaService::class)->tendencia($actual, $anterior))->toBe($esperada);
})->with([
    'up 5 points improves' => [85, 80, 'mejora'],
    'down 5 points worsens' => [75, 80, 'empeora'],
    'small change is stable' => [83, 80, 'estable'],
    'missing data is stable' => [80, null, 'estable'],
]);
