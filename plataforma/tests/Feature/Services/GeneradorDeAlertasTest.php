<?php

use App\Enums\TipoAlerta;
use App\Models\Alerta;
use App\Models\Paciente;
use App\Models\Toma;
use App\Models\Tratamiento;
use App\Services\GeneradorDeAlertas;

beforeEach(function () {
    $this->freezeTime();
    $this->paciente = Paciente::factory()->create(['vinculado_at' => now()->subDays(20)]);
});

function generarAlertas(): array
{
    return app(GeneradorDeAlertas::class)->sincronizar();
}

it('raises a low adherence alert with the affected medication', function () {
    $tratamiento = Tratamiento::factory()->for($this->paciente)->create(['inventario' => null]);
    Toma::factory()->tomada()->for($tratamiento)->create(['programada_para' => now()->subDay(), 'registrada_en' => now()->subDay()]);
    Toma::factory()->count(3)->noTomada()->for($tratamiento)->sequence(fn ($s) => ['programada_para' => now()->subDays($s->index + 2)])->create();

    generarAlertas();

    expect(Alerta::query()->sole())
        ->tipo->toBe(TipoAlerta::Critica)
        ->detalle->toEqual(['medicamentos' => [['medicamento' => $tratamiento->farmaco->nombre_comercial, 'porcentaje' => 25]]]);
});

it('raises a no-records alert after the configured days without registering', function () {
    $tratamiento = Tratamiento::factory()->for($this->paciente)->create(['inventario' => null]);
    Toma::factory()->tomada()->for($tratamiento)->create(['programada_para' => now()->subDays(4), 'registrada_en' => now()->subDays(4)]);

    generarAlertas();

    expect(Alerta::query()->sole())->tipo->toBe(TipoAlerta::SinRegistro)->detalle->toBe(['dias' => 4]);
});

it('raises one alert per medication run out, ignoring untracked inventory', function () {
    $agotado = Tratamiento::factory()->for($this->paciente)->create(['inventario' => 0]);
    Tratamiento::factory()->for($this->paciente)->create(['inventario' => null]);
    Toma::factory()->tomada()->for($agotado)->create(['programada_para' => now()->subHour(), 'registrada_en' => now()->subHour()]);

    generarAlertas();

    expect(Alerta::query()->sole())->clave->toBe('inventario-'.$agotado->id)->tipo->toBe(TipoAlerta::Inventario);
});

it('removes alerts whose condition cleared and keeps reviewed ones without duplicating', function () {
    $tratamiento = Tratamiento::factory()->for($this->paciente)->create(['inventario' => 0]);
    Toma::factory()->tomada()->for($tratamiento)->create(['programada_para' => now()->subHour(), 'registrada_en' => now()->subHour()]);

    generarAlertas();
    Alerta::query()->update(['revisada_at' => now()]);
    expect(generarAlertas())->toBe(['creadas' => 0, 'eliminadas' => 0])
        ->and(Alerta::query()->sole()->revisada_at)->not->toBeNull();

    $tratamiento->update(['inventario' => 20]);

    expect(generarAlertas())->toBe(['creadas' => 0, 'eliminadas' => 1])
        ->and(Alerta::query()->count())->toBe(0);
});

it('ignores patients who are not active', function () {
    Paciente::factory()->pendiente()->create();
    Paciente::factory()->inactivo()->create(['vinculado_at' => now()->subYear()]);
    $this->paciente->delete();

    generarAlertas();

    expect(Alerta::query()->count())->toBe(0);
});
