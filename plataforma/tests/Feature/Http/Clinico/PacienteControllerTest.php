<?php

use App\Models\Centro;
use App\Models\Paciente;
use App\Models\Pauta;
use App\Models\Toma;
use App\Models\Tratamiento;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('redirects guests to the login form', function () {
    get(route('clinico.pacientes.index'))->assertRedirect(route('clinico.login'));
});

it('lists only the doctor own patients', function () {
    $centro = Centro::factory()->create();
    $medico = User::factory()->medico()->for($centro)->create();
    $propio = Paciente::factory()->for($medico, 'medico')->create(['codigo' => 'PAC-TGN-001']);
    $deColega = Paciente::factory()->for(User::factory()->medico()->for($centro), 'medico')->create(['codigo' => 'PAC-TGN-002']);
    $deOtroCentro = Paciente::factory()->create(['codigo' => 'PAC-BCN-001']);

    actingAs($medico)->get(route('clinico.pacientes.index'))
        ->assertOk()
        ->assertSee($propio->codigo)
        ->assertDontSee($deColega->codigo)
        ->assertDontSee($deOtroCentro->codigo);
});

it('hides patients who were deactivated', function () {
    $medico = User::factory()->medico()->create();
    $inactivo = Paciente::factory()->inactivo()->for($medico, 'medico')->create();

    actingAs($medico)->get(route('clinico.pacientes.index'))->assertDontSee($inactivo->codigo);
});

it('shows the adherence of each medication', function () {
    $this->freezeTime();
    $medico = User::factory()->medico()->create();
    $tratamiento = Tratamiento::factory()->for(Paciente::factory()->for($medico, 'medico'))->create();
    Pauta::factory()->for($tratamiento)->create();
    Toma::factory()->count(3)->tomada()->for($tratamiento)->sequence(fn ($s) => ['programada_para' => now()->subDays($s->index + 1)])->create();
    Toma::factory()->noTomada()->for($tratamiento)->create(['programada_para' => now()->subDays(5)]);

    actingAs($medico)->get(route('clinico.pacientes.index'))
        ->assertOk()
        ->assertSeeInOrder([$tratamiento->farmaco->nombre_comercial, '75%'])
        ->assertSee(__('enums.nivel.critica'));
});

it('runs a constant number of queries regardless of the number of patients', function () {
    $medico = User::factory()->medico()->create();
    $contar = function () use ($medico): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        actingAs($medico)->get(route('clinico.pacientes.index'))->assertOk();

        return count(DB::getQueryLog());
    };
    Tratamiento::factory()->for(Paciente::factory()->for($medico, 'medico'))->has(Pauta::factory())->create();
    $contar();
    $conUno = $contar();

    Tratamiento::factory()->count(4)->for(Paciente::factory()->for($medico, 'medico'))->has(Pauta::factory())->create();

    expect($contar())->toBe($conUno);
});
