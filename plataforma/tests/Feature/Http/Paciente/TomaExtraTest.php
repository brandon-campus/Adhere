<?php

use App\Enums\EstadoToma;
use App\Models\Toma;
use App\Models\Tratamiento;
use App\Services\AdherenciaService;

beforeEach(function () {
    $this->travelTo('2026-11-10 12:00:00');
    $this->tratamiento = Tratamiento::factory()->create(['inventario' => 10]);
    // Toma de esta mañana ya registrada y otra de anoche sin tomar: adherencia del 50 %.
    $this->manana = Toma::factory()->tomada()->for($this->tratamiento)
        ->create(['programada_para' => '2026-11-10 09:00:00', 'registrada_en' => '2026-11-10 09:05:00']);
    Toma::factory()->for($this->tratamiento)
        ->create(['programada_para' => '2026-11-09 21:00:00', 'estado' => EstadoToma::NoTomada]);
});

it('saves a confirmed second dose of the same moment as an extra dose, apart from the scheduled one', function () {
    comoPaciente($this->tratamiento->paciente)
        ->post(route('paciente.tomas.tomada', $this->manana), ['confirmar' => '1'])
        ->assertRedirect(route('paciente.inicio'))
        ->assertSessionHas('estado');

    $extra = Toma::query()->where('extra', true)->sole();

    expect($extra->tratamiento_id)->toBe($this->tratamiento->id)
        ->and($extra->estado)->toBe(EstadoToma::Tomada)
        ->and($extra->registrada_en->equalTo(now()))->toBeTrue()
        ->and($this->manana->fresh()->registrada_en->format('H:i'))->toBe('09:05')
        ->and($this->tratamiento->fresh()->inventario)->toBe(9);
});

it('does not change adherence when an extra dose is registered', function () {
    $adherencia = app(AdherenciaService::class);
    [$desde, $hasta] = $adherencia->periodoActual();
    $antes = $adherencia->porTratamiento([$this->tratamiento->id], $desde, $hasta)[$this->tratamiento->id];

    comoPaciente($this->tratamiento->paciente)
        ->post(route('paciente.tomas.tomada', $this->manana), ['confirmar' => '1']);

    $despues = $adherencia->porTratamiento([$this->tratamiento->id], $desde, now())[$this->tratamiento->id];

    expect(Toma::query()->where('extra', true)->count())->toBe(1)
        ->and($antes)->toMatchArray(['tomadas' => 1, 'total' => 2, 'porcentaje' => 50])
        ->and($despues)->toEqual($antes);
});
