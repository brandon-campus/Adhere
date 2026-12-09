<?php

use App\Models\AuditoriaAcceso;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

/**
 * Restablece el PIN desde la ficha y devuelve el PIN temporal mostrado al profesional.
 */
function restablecerPin(User $medico, Paciente $paciente): string
{
    actingAs($medico)->post(route('clinico.pacientes.pin.restablecer', $paciente))
        ->assertRedirect(route('clinico.pacientes.show', $paciente))
        ->assertSessionHas('pinTemporal');

    auth('web')->logout();

    return session('pinTemporal');
}

it('lets the doctor reset the PIN and unlinks the current phone', function () {
    $paciente = Paciente::factory()->create(['pin_hash' => '1234']);
    comoPaciente($paciente);

    $pin = restablecerPin($paciente->medico, $paciente);

    $paciente->refresh();
    expect($pin)->toMatch('/^\d{4}$/')
        ->and(Hash::check($pin, $paciente->pin_hash))->toBeTrue()
        ->and(Hash::check('1234', $paciente->pin_hash))->toBeFalse()
        ->and($paciente->debe_cambiar_pin)->toBeTrue()
        ->and($paciente->dispositivo_token_hash)->toBeNull()
        ->and(AuditoriaAcceso::query()->where('paciente_id', $paciente->id)->where('accion', 'restablecer_pin')->exists())->toBeTrue();
});

it('forces the patient to choose a new PIN after signing in with the temporary one', function () {
    $paciente = Paciente::factory()->create(['pin_hash' => '1234']);
    $pin = restablecerPin($paciente->medico, $paciente);

    $cookie = post(route('paciente.login.store'), ['codigo' => $paciente->codigo, 'pin' => $pin])
        ->getCookie(config('adhere.cookie_dispositivo'), decrypt: false);
    $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue());

    $this->get(route('paciente.inicio'))->assertRedirect(route('paciente.pin.edit'));
    $this->get(route('paciente.pin.edit'))->assertOk();

    $this->put(route('paciente.pin.update'), ['pin' => '5678', 'pin_confirmation' => '5678'])
        ->assertRedirect(route('paciente.inicio'));

    $paciente->refresh();
    expect($paciente->debe_cambiar_pin)->toBeFalse()
        ->and(Hash::check('5678', $paciente->pin_hash))->toBeTrue();
    $this->get(route('paciente.inicio'))->assertOk();
});

it('rejects a new PIN that is not confirmed', function () {
    $paciente = Paciente::factory()->create(['debe_cambiar_pin' => true]);

    comoPaciente($paciente)->put(route('paciente.pin.update'), ['pin' => '5678', 'pin_confirmation' => '0000'])
        ->assertSessionHasErrors('pin');

    expect($paciente->fresh()->debe_cambiar_pin)->toBeTrue();
});

it('does not let another doctor reset the PIN', function () {
    $paciente = Paciente::factory()->create(['pin_hash' => '1234']);

    actingAs(User::factory()->medico()->create())
        ->post(route('clinico.pacientes.pin.restablecer', $paciente))
        ->assertForbidden();

    expect(Hash::check('1234', $paciente->fresh()->pin_hash))->toBeTrue();
});

it('does not reset the PIN of a patient who has not registered yet', function () {
    $paciente = Paciente::factory()->pendiente()->create();

    actingAs($paciente->medico)
        ->post(route('clinico.pacientes.pin.restablecer', $paciente))
        ->assertNotFound();
});
