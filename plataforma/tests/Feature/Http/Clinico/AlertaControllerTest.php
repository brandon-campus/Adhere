<?php

use App\Enums\TipoAlerta;
use App\Models\Alerta;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->medico = User::factory()->medico()->create();
    $this->paciente = Paciente::factory()->for($this->medico, 'medico')->create(['codigo' => 'PAC-TGN-001']);
});

it('does not link the alerts from the sidebar nor generate them on a schedule', function () {
    Alerta::factory()->for($this->paciente)->create();

    actingAs($this->medico)->get(route('clinico.pacientes.index'))
        ->assertOk()
        ->assertDontSee(route('clinico.alertas.index'), false);

    expect(collect(app(Schedule::class)->events())->contains(fn ($evento): bool => str_contains((string) $evento->command, 'alertas:generar')))->toBeFalse();
});

it('lists the pending alerts of the doctor own patients', function () {
    Alerta::factory()->for($this->paciente)->create(['detalle' => ['medicamentos' => [['medicamento' => 'Enalapril', 'porcentaje' => 55]]]]);
    Alerta::factory()->for(Paciente::factory()->state(['codigo' => 'PAC-TGN-999']))->create();

    actingAs($this->medico)->get(route('clinico.alertas.index'))
        ->assertOk()
        ->assertSee('PAC-TGN-001')
        ->assertSee('Enalapril (55 %)')
        ->assertDontSee('PAC-TGN-999');
});

it('filters alerts by type', function () {
    Alerta::factory()->for($this->paciente)->create(['tipo' => TipoAlerta::SinRegistro, 'clave' => 'sin_registro', 'detalle' => ['dias' => 4]]);
    Alerta::factory()->for($this->paciente)->create(['tipo' => TipoAlerta::Inventario, 'clave' => 'inventario-1', 'detalle' => ['medicamento' => 'Metformina']]);

    actingAs($this->medico)->get(route('clinico.alertas.index', ['tipo' => 'inventario']))
        ->assertSee('Metformina')
        ->assertDontSee('4 días sin registrar');
});

it('marks an alert as reviewed and hides it unless asked', function () {
    $alerta = Alerta::factory()->for($this->paciente)->create(['tipo' => TipoAlerta::Inventario, 'clave' => 'inventario-1', 'detalle' => ['medicamento' => 'Metformina']]);

    actingAs($this->medico)->patch(route('clinico.alertas.revisar', $alerta))->assertRedirect();

    expect($alerta->fresh())->revisada_at->not->toBeNull()->revisada_por->toBe($this->medico->id);

    actingAs($this->medico)->get(route('clinico.alertas.index'))->assertDontSee('Metformina');
    actingAs($this->medico)->get(route('clinico.alertas.index', ['revisadas' => 1]))->assertSee('Metformina')->assertSee($this->medico->name);
});

it('forbids reviewing alerts of another doctor patient', function () {
    $ajena = Alerta::factory()->create();

    actingAs($this->medico)->patch(route('clinico.alertas.revisar', $ajena))->assertForbidden();

    expect($ajena->fresh()->revisada_at)->toBeNull();
});
