<?php

use App\Http\Requests\Clinico\IniciarSesionRequest;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

it('renders the login form', function () {
    get(route('clinico.login'))->assertOk()->assertSee(__('Acceso profesional'));
});

it('logs a doctor in and sends them to their patients', function () {
    $medico = User::factory()->medico()->create();

    post(route('clinico.login.store'), ['email' => $medico->email, 'password' => 'password'])
        ->assertRedirect(route('clinico.pacientes.index'));

    assertAuthenticatedAs($medico);
});

it('sends the superadmin to the administration panel', function () {
    $superadmin = User::factory()->superadmin()->create();

    post(route('clinico.login.store'), ['email' => $superadmin->email, 'password' => 'password'])
        ->assertRedirect('/admin');
});

it('rejects a wrong password', function () {
    $medico = User::factory()->medico()->create();

    post(route('clinico.login.store'), ['email' => $medico->email, 'password' => 'incorrecta'])
        ->assertSessionHasErrors('email');

    assertGuest();
});

it('rejects a blocked doctor with the right password', function () {
    $medico = User::factory()->medico()->bloqueado()->create();

    post(route('clinico.login.store'), ['email' => $medico->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    assertGuest();
});

it('rejects a doctor who has been removed', function () {
    $medico = User::factory()->medico()->create();
    $medico->delete();

    post(route('clinico.login.store'), ['email' => $medico->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    assertGuest();
});

it('locks the login after too many failed attempts', function () {
    $this->freezeTime();
    $medico = User::factory()->medico()->create();

    foreach (range(1, IniciarSesionRequest::MAX_INTENTOS) as $intento) {
        post(route('clinico.login.store'), ['email' => $medico->email, 'password' => 'incorrecta']);
    }

    post(route('clinico.login.store'), ['email' => $medico->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('Demasiados intentos. Vuelve a intentarlo en :segundos segundos.', ['segundos' => 60])]);

    assertGuest();
});

it('logs out and returns to the login form', function () {
    actingAs(User::factory()->medico()->create())
        ->post(route('clinico.logout'))
        ->assertRedirect(route('clinico.login'));

    assertGuest();
});

it('signs out a doctor who is blocked during an open session', function () {
    $medico = User::factory()->medico()->create();
    actingAs($medico);
    $medico->update(['bloqueado_at' => now()]);

    get(route('clinico.pacientes.index'))->assertRedirect(route('clinico.login'));

    assertGuest();
});
