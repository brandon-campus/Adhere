<?php

use App\Models\Paciente;

it('stores the browser push subscription for the patient', function () {
    $paciente = Paciente::factory()->create();

    comoPaciente($paciente)->postJson(route('paciente.push.store'), [
        'endpoint' => 'https://push.example.test/abc',
        'keys' => ['p256dh' => 'clave-publica', 'auth' => 'secreto'],
    ])->assertCreated();

    expect($paciente->pushSubscriptions()->sole())
        ->endpoint->toBe('https://push.example.test/abc')
        ->public_key->toBe('clave-publica');
});

it('rejects a subscription without encryption keys or over plain http', function (array $datos) {
    comoPaciente(Paciente::factory()->create())->postJson(route('paciente.push.store'), $datos)->assertUnprocessable();
})->with([
    'missing keys' => [['endpoint' => 'https://push.example.test/abc']],
    'plain http' => [['endpoint' => 'http://push.example.test/abc', 'keys' => ['p256dh' => 'a', 'auth' => 'b']]],
]);

it('requires a linked device to subscribe', function () {
    $this->postJson(route('paciente.push.store'), [
        'endpoint' => 'https://push.example.test/abc', 'keys' => ['p256dh' => 'a', 'auth' => 'b'],
    ])->assertUnauthorized();
});

it('stops sending reminders to a device after logging out', function () {
    $paciente = Paciente::factory()->create();
    $paciente->updatePushSubscription('https://push.example.test/abc', 'a', 'b');

    comoPaciente($paciente)->post(route('paciente.logout'));

    expect($paciente->pushSubscriptions()->count())->toBe(0);
});

it('stops sending reminders to the old phone when the patient links a new one', function () {
    $paciente = Paciente::factory()->create(['pin_hash' => '1234']);
    $paciente->updatePushSubscription('https://push.example.test/viejo', 'a', 'b');

    $this->post(route('paciente.login.store'), ['codigo' => $paciente->codigo, 'pin' => '1234']);

    expect($paciente->pushSubscriptions()->count())->toBe(0);
});
