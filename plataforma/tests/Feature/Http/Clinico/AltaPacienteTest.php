<?php

use App\Enums\EstadoPaciente;
use App\Models\Centro;
use App\Models\Paciente;
use App\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->centro = Centro::factory()->create(['codigo' => 'TGN']);
    $this->medico = User::factory()->medico()->for($this->centro)->create();
});

it('shows the add patient button to doctors', function () {
    actingAs($this->medico)->get(route('clinico.pacientes.index'))
        ->assertOk()
        ->assertSee(__('Añadir paciente'))
        ->assertSee(__('Nuevo paciente'));
});

it('suggests an unused code of the doctor centre', function () {
    Paciente::factory()->for($this->centro)->create(['codigo' => 'PAC-TGN-001']);

    $codigo = actingAs($this->medico)->getJson(route('clinico.pacientes.codigo'))
        ->assertOk()
        ->json('codigo');

    expect($codigo)->toMatch('/^PAC-TGN-\d{3}$/')->not->toBe('PAC-TGN-001');
});

it('creates a pending patient with only the code', function () {
    actingAs($this->medico)->post(route('clinico.pacientes.store'), ['codigo' => 'pac-tgn-123', 'nombre' => 'Ana Real', 'carga' => 'paciente'])
        ->assertRedirect(route('clinico.pacientes.index'))
        ->assertSessionHas('estado');

    $paciente = Paciente::query()->sole();

    expect($paciente)
        ->codigo->toBe('PAC-TGN-123')
        ->estado->toBe(EstadoPaciente::Pendiente)
        ->centro_id->toBe($this->centro->id)
        ->medico_id->toBe($this->medico->id)
        ->and(json_encode($paciente->getAttributes()))->not->toContain('Ana Real');
});

it('lists the new pending patient so the doctor can find it', function () {
    Paciente::factory()->pendiente()->for($this->centro)->for($this->medico, 'medico')->create(['codigo' => 'PAC-TGN-123']);

    actingAs($this->medico)->get(route('clinico.pacientes.index'))
        ->assertSee('PAC-TGN-123')
        ->assertSee(__('Pendiente de registro'));
});

it('rejects codes already used or from another centre', function (string $codigo) {
    Paciente::factory()->create(['codigo' => 'PAC-TGN-001']);

    actingAs($this->medico)->post(route('clinico.pacientes.store'), ['codigo' => $codigo, 'carga' => 'paciente'])
        ->assertSessionHasErrors('codigo');

    expect(Paciente::query()->count())->toBe(1);
})->with(['used' => 'PAC-TGN-001', 'other centre' => 'PAC-BCN-002', 'malformed' => 'PAC-TGN-12']);

it('only lets doctors with a centre create patients', function () {
    $sinCentro = User::factory()->medico()->create(['centro_id' => null]);

    actingAs($sinCentro)->getJson(route('clinico.pacientes.codigo'))->assertForbidden();
    actingAs($sinCentro)->post(route('clinico.pacientes.store'), ['codigo' => 'PAC-TGN-555', 'carga' => 'paciente'])->assertForbidden();
    actingAs($sinCentro)->get(route('clinico.pacientes.index'))->assertDontSee(__('Añadir paciente'));
});
