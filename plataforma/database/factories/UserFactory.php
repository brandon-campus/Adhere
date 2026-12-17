<?php

namespace Database\Factories;

use App\Enums\Profesion;
use App\Enums\Rol;
use App\Models\Centro;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'centro_id' => Centro::factory(),
            'rol' => Rol::Medico,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'debe_cambiar_password' => false,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Superadministrador del equipo Adhere (sin centro).
     */
    public function superadmin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'rol' => Rol::Superadmin,
            'centro_id' => null,
        ]);
    }

    /**
     * Profesional sanitario de un centro.
     */
    public function medico(): static
    {
        return $this->state(fn (array $attributes): array => [
            'rol' => Rol::Medico,
            'profesion' => Profesion::Medicina,
        ]);
    }

    /**
     * Profesional bloqueado por el superadministrador.
     */
    public function bloqueado(): static
    {
        return $this->state(fn (array $attributes): array => [
            'bloqueado_at' => now(),
        ]);
    }

    /**
     * Profesional con contraseña temporal pendiente de cambiar.
     */
    public function primerAcceso(): static
    {
        return $this->state(fn (array $attributes): array => [
            'debe_cambiar_password' => true,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }
}
