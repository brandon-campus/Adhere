<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;

it('forces a doctor with a temporary password to change it first', function () {
    actingAs(User::factory()->medico()->primerAcceso()->create())
        ->get(route('clinico.pacientes.index'))
        ->assertRedirect(route('clinico.password.edit'));
});

it('changes the password and lets the doctor in', function () {
    $medico = User::factory()->medico()->primerAcceso()->create();

    actingAs($medico)
        ->put(route('clinico.password.update'), [
            'password_actual' => 'password',
            'password' => 'NuevaClave2026x',
            'password_confirmation' => 'NuevaClave2026x',
        ])
        ->assertRedirect(route('clinico.pacientes.index'));

    $medico->refresh();
    expect($medico->debe_cambiar_password)->toBeFalse()
        ->and(Hash::check('NuevaClave2026x', $medico->password))->toBeTrue();
});

it('rejects a weak or reused password', function (string $nueva, string $campoConError) {
    $medico = User::factory()->medico()->primerAcceso()->create();

    actingAs($medico)
        ->put(route('clinico.password.update'), [
            'password_actual' => 'password',
            'password' => $nueva,
            'password_confirmation' => $nueva,
        ])
        ->assertSessionHasErrors($campoConError);

    expect($medico->fresh()->debe_cambiar_password)->toBeTrue();
})->with([
    'too short' => ['corta1', 'password'],
    'no numbers' => ['SoloLetrasLargas', 'password'],
    'same as current' => ['password', 'password'],
]);

it('requires the current password', function () {
    actingAs(User::factory()->medico()->primerAcceso()->create())
        ->put(route('clinico.password.update'), [
            'password_actual' => 'incorrecta',
            'password' => 'NuevaClave2026x',
            'password_confirmation' => 'NuevaClave2026x',
        ])
        ->assertSessionHasErrors('password_actual');
});
