<?php

use App\Enums\TipoDocumentoLegal;
use App\Models\AvisoLegal;
use App\Models\Consentimiento;
use App\Models\Paciente;
use App\Models\SolicitudEliminacion;
use Database\Seeders\TextosLegalesSeeder;

/**
 * Paciente que aceptó una versión anterior a la vigente.
 */
function pacienteConPoliticaAntigua(): Paciente
{
    $paciente = Paciente::factory()->create();
    Consentimiento::factory()->for($paciente)->for(AvisoLegal::factory()->create(['publicado_at' => now()->subMonth()]), 'avisoLegal')->create();

    return $paciente;
}

it('asks a registered patient to accept a new privacy policy before going on', function () {
    $paciente = pacienteConPoliticaAntigua();
    $nueva = AvisoLegal::factory()->create(['contenido' => ['es' => 'Texto nuevo']]);
    $cliente = comoPaciente($paciente);

    $cliente->get(route('paciente.inicio'))->assertRedirect(route('paciente.privacidad.edit'));
    $cliente->get(route('paciente.privacidad.edit'))->assertOk()->assertSee('Texto nuevo');
    $cliente->post(route('paciente.privacidad.update'), ['acepto' => '1', 'politica_id' => $nueva->id])->assertRedirect(route('paciente.inicio'));
    $cliente->get(route('paciente.inicio'))->assertOk();

    expect($paciente->consentimientos()->count())->toBe(2);
});

it('does not accept without the box or with an old version', function () {
    $paciente = pacienteConPoliticaAntigua();
    $antigua = $paciente->consentimientos()->sole()->aviso_legal_id;
    $nueva = AvisoLegal::factory()->create();
    $cliente = comoPaciente($paciente);

    $cliente->post(route('paciente.privacidad.update'), ['politica_id' => $nueva->id])->assertSessionHasErrors('acepto');
    $cliente->post(route('paciente.privacidad.update'), ['acepto' => '1', 'politica_id' => $antigua])->assertSessionHasErrors('politica_id');

    expect($paciente->consentimientos()->count())->toBe(1);
});

it('does not interrupt the patient for a legal notice or a draft', function () {
    $paciente = pacienteConPoliticaAntigua();
    AvisoLegal::factory()->create(['tipo' => TipoDocumentoLegal::AvisoLegal]);
    AvisoLegal::factory()->create(['publicado_at' => null]);

    comoPaciente($paciente)->get(route('paciente.inicio'))->assertOk();
});

it('lets the patient ask for deletion without accepting', function () {
    $paciente = pacienteConPoliticaAntigua();
    AvisoLegal::factory()->create();

    comoPaciente($paciente)->post(route('paciente.perfil.eliminacion'));

    expect(SolicitudEliminacion::query()->where('paciente_id', $paciente->id)->exists())->toBeTrue();
});

it('answers the assistant requests with an error instead of a page', function () {
    $paciente = pacienteConPoliticaAntigua();
    AvisoLegal::factory()->create();

    comoPaciente($paciente)->postJson(route('paciente.asistente.mensajes.store'), ['texto' => 'Hola'])->assertConflict();
});

it('publishes the client texts once, without replacing a later version', function () {
    $this->seed(TextosLegalesSeeder::class);
    $politica = AvisoLegal::vigente(TipoDocumentoLegal::Privacidad);
    expect($politica->version)->toBe(TextosLegalesSeeder::VERSION)
        ->and($politica->tienePendientes())->toBeFalse()
        ->and(AvisoLegal::vigente(TipoDocumentoLegal::AvisoLegal))->not->toBeNull();

    $this->travel(1)->days();
    $posterior = AvisoLegal::factory()->create();
    $this->travel(1)->days();
    $this->seed(TextosLegalesSeeder::class);

    expect(AvisoLegal::vigente(TipoDocumentoLegal::Privacidad)->is($posterior))->toBeTrue()
        ->and(AvisoLegal::query()->count())->toBe(3);
});
