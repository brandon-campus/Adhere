<?php

use App\Http\Requests\Paciente\RecuperarCuentaRequest;
use App\Models\Paciente;

use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

it('redirects visitors without a linked device to the welcome screen', function () {
    get(route('paciente.inicio'))->assertRedirect(route('paciente.bienvenida'));
});

it('recognises the patient from the device cookie', function () {
    $paciente = Paciente::factory()->create();

    comoPaciente($paciente)->get(route('paciente.inicio'))->assertOk();

    assertAuthenticatedAs($paciente, 'paciente');
});

it('restores the signed-in patient from the session on later requests', function () {
    $paciente = Paciente::factory()->create();

    expect(auth('paciente')->getProvider()->retrieveById($paciente->id)?->is($paciente))->toBeTrue();
});

it('signs in on a new device with code and PIN and unlinks the old one', function () {
    $tokenAnterior = str_repeat('a', 64);
    $paciente = Paciente::factory()->create(['pin_hash' => '1234', 'dispositivo_token_hash' => hash('sha256', $tokenAnterior)]);

    post(route('paciente.login.store'), ['codigo' => strtolower($paciente->codigo), 'pin' => '1234'])
        ->assertRedirect(route('paciente.inicio'))
        ->assertCookie(config('adhere.cookie_dispositivo'));

    expect($paciente->fresh()->dispositivo_token_hash)->not->toBe(hash('sha256', $tokenAnterior));
    auth('paciente')->logout();
    $this->withCookie(config('adhere.cookie_dispositivo'), $tokenAnterior)
        ->get(route('paciente.inicio'))
        ->assertRedirect(route('paciente.bienvenida'));
});

it('rejects a wrong PIN', function () {
    $paciente = Paciente::factory()->create(['pin_hash' => '1234']);

    post(route('paciente.login.store'), ['codigo' => $paciente->codigo, 'pin' => '9999'])->assertSessionHasErrors('codigo');

    assertGuest('paciente');
});

it('does not sign in a patient whose code is still pending', function () {
    $paciente = Paciente::factory()->pendiente()->create(['pin_hash' => '1234']);

    post(route('paciente.login.store'), ['codigo' => $paciente->codigo, 'pin' => '1234'])->assertSessionHasErrors('codigo');
});

it('locks the PIN after too many failed attempts', function () {
    $this->freezeTime();
    $paciente = Paciente::factory()->create(['pin_hash' => '1234']);

    foreach (range(1, RecuperarCuentaRequest::MAX_INTENTOS) as $intento) {
        post(route('paciente.login.store'), ['codigo' => $paciente->codigo, 'pin' => '0000']);
    }

    post(route('paciente.login.store'), ['codigo' => $paciente->codigo, 'pin' => '1234'])
        ->assertSessionHasErrors(['codigo' => __('Demasiados intentos. Vuelve a intentarlo en :segundos segundos.', ['segundos' => 60])]);
});

it('signs out a patient who was deactivated by the professional', function () {
    $paciente = Paciente::factory()->create();
    $cliente = comoPaciente($paciente);
    $paciente->update(['estado' => 'inactivo']);

    $cliente->get(route('paciente.inicio'))->assertRedirect(route('paciente.bienvenida'));
});

it('offers a visible log out button on every tab', function (string $ruta) {
    $paciente = Paciente::factory()->create();

    comoPaciente($paciente)->get(route($ruta))
        ->assertOk()
        ->assertSee('action="'.route('paciente.logout').'"', false)
        ->assertSee(__('Cerrar sesión'));
})->with(['paciente.inicio', 'paciente.tratamiento', 'paciente.enfermedad', 'paciente.perfil']);

it('logs out and forgets the device', function () {
    $paciente = Paciente::factory()->create();

    comoPaciente($paciente)->post(route('paciente.logout'))
        ->assertRedirect(route('paciente.bienvenida'))
        ->assertCookieExpired(config('adhere.cookie_dispositivo'));
});
