<?php

use App\Models\Toma;
use App\Models\Tratamiento;

it('shows six months of adherence and this month per medication', function () {
    $this->travelTo('2026-11-12 09:00:00');
    $tratamiento = Tratamiento::factory()->create();
    Toma::factory()->tomada()->for($tratamiento)->create(['programada_para' => '2026-11-10 08:00:00']);
    Toma::factory()->noTomada()->for($tratamiento)->create(['programada_para' => '2026-11-11 08:00:00']);
    Toma::factory()->tomada()->for($tratamiento)->create(['programada_para' => '2026-09-15 08:00:00']);

    comoPaciente($tratamiento->paciente)->get(route('paciente.adherencia'))
        ->assertOk()
        ->assertViewHas('meses', fn ($meses) => $meses->count() === 6
            && $meses->last()['porcentaje'] === 50
            && $meses[3]['porcentaje'] === 100
            && $meses[0]['porcentaje'] === null)
        ->assertSee(__(':tomadas de :total tomas', ['tomadas' => 1, 'total' => 2]));
});
