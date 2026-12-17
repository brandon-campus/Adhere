<?php

use App\Enums\TipoNotificacion;
use App\Models\Paciente;
use App\Models\Toma;
use App\Models\Tratamiento;
use App\Notifications\RecordatorioResumen;
use App\Notifications\RecordatorioToma;
use Illuminate\Support\Facades\Notification;

function pacienteSuscrito(TipoNotificacion $tipo = TipoNotificacion::Toma, array $atributos = []): Paciente
{
    $paciente = Paciente::factory()->create(['tipo_notificacion' => $tipo, ...$atributos]);
    $paciente->updatePushSubscription('https://push.example.test/'.$paciente->id, 'clave', 'secreto');

    return $paciente;
}

it('sends a push reminder for the dose that is due now and only once', function () {
    $this->freezeTime();
    $paciente = pacienteSuscrito();
    $toma = Toma::factory()->for(Tratamiento::factory()->for($paciente))->create(['programada_para' => now()->subMinutes(2)]);
    Notification::fake();

    $this->artisan('avisos:tomas')->assertSuccessful();
    $this->artisan('avisos:tomas')->assertSuccessful();

    Notification::assertSentToTimes($paciente, RecordatorioToma::class, 1);
    expect($toma->fresh()->notificada_at)->not->toBeNull();
});

it('links the reminder to the dose question in the app', function () {
    $paciente = pacienteSuscrito();
    $toma = Toma::factory()->for(Tratamiento::factory()->for($paciente))->create(['programada_para' => now()->subMinute()]);

    $mensaje = (new RecordatorioToma($toma))->toWebPush($paciente, new RecordatorioToma($toma))->toArray();

    expect($mensaje['data']['url'])->toBe(route('paciente.inicio', ['toma' => $toma->id]))
        ->and($mensaje['body'])->toContain($toma->tratamiento->farmaco->nombre_comercial)
        ->and($mensaje['body'])->not->toContain($paciente->codigo);
});

it('does not remind doses that are not due, already registered or of patients without push', function () {
    $this->freezeTime();
    $suscrito = pacienteSuscrito();
    $sinSuscripcion = Paciente::factory()->create();
    $resumen = pacienteSuscrito(TipoNotificacion::Diaria);
    Toma::factory()->for(Tratamiento::factory()->for($suscrito))->create(['programada_para' => now()->addMinutes(30)]);
    Toma::factory()->tomada()->for(Tratamiento::factory()->for($suscrito))->create(['programada_para' => now()->subMinute()]);
    Toma::factory()->for(Tratamiento::factory()->for($sinSuscripcion))->create(['programada_para' => now()->subMinute()]);
    Toma::factory()->for(Tratamiento::factory()->for($resumen))->create(['programada_para' => now()->subMinute()]);
    Notification::fake();

    $this->artisan('avisos:tomas')->assertSuccessful();

    Notification::assertNothingSent();
});

it('sends the daily summary only to patients with doses of today left to record', function () {
    $this->travelTo('2026-11-12 21:30:00');
    $conTomas = pacienteSuscrito(TipoNotificacion::Diaria);
    $sinTomas = pacienteSuscrito(TipoNotificacion::Diaria);
    Toma::factory()->tomada()->for(Tratamiento::factory()->for($sinTomas))->create(['programada_para' => '2026-11-12 09:00:00']);
    Toma::factory()->for(Tratamiento::factory()->for($sinTomas)->state(['seguimiento_app' => false]))->create(['programada_para' => '2026-11-12 09:00:00']);
    Toma::factory()->count(2)->for(Tratamiento::factory()->for($conTomas))->sequence(['programada_para' => '2026-11-12 09:00:00'], ['programada_para' => '2026-11-12 21:00:00'])->create();
    Notification::fake();

    $this->artisan('avisos:resumen', ['tipo' => 'diaria'])->assertSuccessful();

    Notification::assertSentTo($conTomas, RecordatorioResumen::class, fn (RecordatorioResumen $n) => $n->tomasHoy === 2
        && $n->toWebPush($conTomas, $n)->toArray()['data']['url'] === route('paciente.registro-diario'));
    Notification::assertNotSentTo($sinTomas, RecordatorioResumen::class);
});

it('sends the weekly summary only to patients with that reminder', function () {
    $this->travelTo('2026-11-16 08:00:00');
    $semanal = pacienteSuscrito(TipoNotificacion::Semanal);
    $porToma = pacienteSuscrito();
    foreach ([$semanal, $porToma] as $paciente) {
        Toma::factory()->for(Tratamiento::factory()->for($paciente))->create(['programada_para' => '2026-11-16 20:00:00']);
    }
    Notification::fake();

    $this->artisan('avisos:resumen', ['tipo' => 'semanal'])->assertSuccessful();

    Notification::assertSentTo($semanal, RecordatorioResumen::class);
    Notification::assertNotSentTo($porToma, RecordatorioResumen::class);
});

it('rejects an unknown summary type', function () {
    $this->artisan('avisos:resumen', ['tipo' => 'toma'])->assertFailed();
});
