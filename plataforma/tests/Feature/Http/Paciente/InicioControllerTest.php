<?php

use App\Models\Pauta;
use App\Models\Toma;
use App\Models\Tratamiento;
use App\Services\Ajustes;

it('lists today pending doses and today registered ones', function () {
    $this->travelTo('2026-11-10 09:00:00');
    $tratamiento = Tratamiento::factory()->create();
    Toma::factory()->for($tratamiento)->create(['programada_para' => '2026-11-10 20:00:00']);
    Toma::factory()->tomada()->for($tratamiento)->create(['programada_para' => '2026-11-10 08:00:00', 'registrada_en' => '2026-11-10 08:05:00']);
    Toma::factory()->for($tratamiento)->create(['programada_para' => '2026-11-11 08:00:00']);

    comoPaciente($tratamiento->paciente)->get(route('paciente.inicio'))
        ->assertOk()
        ->assertSeeInOrder([__('Próximas tomas'), '20:00', __('Registradas hoy'), __('Tomada :hora', ['hora' => '08:05'])])
        ->assertDontSee('2026-11-11');
});

it('offers every pending dose of today ordered by time, with the off-schedule warning', function () {
    $this->travelTo('2026-11-10 11:00:00');
    $tratamiento = Tratamiento::factory()->create();
    $lejana = Toma::factory()->for($tratamiento)->create(['programada_para' => '2026-11-10 22:00:00']);
    $proxima = Toma::factory()->for($tratamiento)->create(['programada_para' => '2026-11-10 12:30:00']);
    Toma::factory()->for($tratamiento)->create(['programada_para' => '2026-11-11 08:00:00']);

    comoPaciente($tratamiento->paciente)->get(route('paciente.inicio'))
        ->assertViewHas('candidatas', fn ($candidatas) => $candidatas->pluck('id')->all() === [$proxima->id, $lejana->id])
        ->assertDontSee('Desde las')
        ->assertSee(__('Tu hora habitual es a las :hora. ¿Quieres registrarla ahora?'), false)
        ->assertSee(__('Sí, registrar'));
});

it('tells the patient that a treatment ended when nothing is left to take', function () {
    $this->travelTo('2026-12-17 23:00:00');
    $tratamiento = Tratamiento::factory()->create();
    Pauta::factory()->for($tratamiento)->create(['inicio' => '2026-11-25', 'fin' => '2026-12-04']);
    $cliente = comoPaciente($tratamiento->paciente);

    $cliente->get(route('paciente.inicio'))
        ->assertSee(__('Tu tratamiento de :medicamento terminó el :fecha.', ['medicamento' => $tratamiento->farmaco->nombre_comercial, 'fecha' => '4 de diciembre']))
        ->assertDontSee(__('No te quedan tomas hoy.'));

    // Con otro medicamento aún en curso, no se avisa: todavía tiene tomas.
    Toma::factory()->for(Tratamiento::factory()->for($tratamiento->paciente))->create(['programada_para' => '2026-12-18 09:00:00']);

    $cliente->get(route('paciente.inicio'))->assertDontSee(__('Tu tratamiento de :medicamento terminó el :fecha.', ['medicamento' => $tratamiento->farmaco->nombre_comercial, 'fecha' => '4 de diciembre']));
});

it('shows the figure for other people with similar medication, unless the admin sets it to zero', function () {
    $paciente = Tratamiento::factory()->create()->paciente;
    $cliente = comoPaciente($paciente);

    $cliente->get(route('paciente.inicio'))->assertSeeInOrder([__('Tú'), '90%', __('Otras personas con medicación similar')]);

    app(Ajustes::class)->set('fuente_otras_personas', '[DEMO] Estudio de ejemplo');
    app(Ajustes::class)->olvidar();
    $cliente->get(route('paciente.inicio'))->assertSee('[DEMO] Estudio de ejemplo');

    app(Ajustes::class)->set('adherencia_otras_personas', 0);
    app(Ajustes::class)->olvidar();
    $cliente->get(route('paciente.inicio'))->assertDontSee(__('Otras personas con medicación similar'));
});

it('shows this month adherence', function () {
    $this->travelTo('2026-11-10 09:00:00');
    $tratamiento = Tratamiento::factory()->create();
    Toma::factory()->count(3)->tomada()->for($tratamiento)->sequence(fn ($s) => ['programada_para' => now()->subDays($s->index + 1)])->create();
    Toma::factory()->noTomada()->for($tratamiento)->create(['programada_para' => now()->subDays(5)]);
    Toma::factory()->tomada()->for($tratamiento)->create(['programada_para' => '2026-10-20 08:00:00']);

    comoPaciente($tratamiento->paciente)->get(route('paciente.inicio'))->assertSee('75%');
});

it('warns when the inventory covers less than the configured days', function () {
    $tratamiento = Tratamiento::factory()->create(['inventario' => 4]);
    Pauta::factory()->for($tratamiento)->create(['horas' => ['08:00', '20:00']]);

    comoPaciente($tratamiento->paciente)->get(route('paciente.inicio'))
        ->assertSee(trans_choice(':count día|:count días', 2));
});

it('opens the dose question from a notification link only for the patient own dose', function () {
    $tratamiento = Tratamiento::factory()->create();
    $propia = Toma::factory()->for($tratamiento)->create(['programada_para' => now()->addMinutes(10)]);
    $ajena = Toma::factory()->create(['programada_para' => now()->addMinutes(10)]);
    $cliente = comoPaciente($tratamiento->paciente);

    $cliente->get(route('paciente.inicio', ['toma' => $propia->id]))->assertViewHas('tomaAbierta', $propia->id);
    $cliente->get(route('paciente.inicio', ['toma' => $ajena->id]))->assertViewHas('tomaAbierta', null);
});

it('shows the next dose when none are left today', function () {
    $this->travelTo('2026-11-13 14:55:00');
    $tratamiento = Tratamiento::factory()->create();
    Toma::factory()->for($tratamiento)->create(['programada_para' => '2026-11-14 11:00:00']);
    Toma::factory()->for($tratamiento)->create(['programada_para' => '2026-11-15 11:00:00']);

    comoPaciente($tratamiento->paciente)->get(route('paciente.inicio'))
        ->assertOk()
        ->assertSee(__('No te quedan tomas hoy.'))
        ->assertSee(__('Próxima toma: :dia · :hora', ['dia' => __('mañana'), 'hora' => '11:00']))
        ->assertSee($tratamiento->farmaco->nombre_comercial);
});
