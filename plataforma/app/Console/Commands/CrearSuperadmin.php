<?php

namespace App\Console\Commands;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Crea (o recupera) una cuenta de superadministrador con una contraseña nueva que se muestra una sola vez.
 * Pensado para la instalación: el seeder por defecto ya no crea usuarios.
 */
#[Signature('adhere:crear-superadmin {email : Correo del superadministrador} {--nombre=Administración Adhere : Nombre visible}')]
#[Description('Crea un superadministrador (o le da una contraseña nueva) y muestra la contraseña una sola vez')]
class CrearSuperadmin extends Command
{
    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->error('El correo no es válido.');

            return self::FAILURE;
        }

        $existente = User::withTrashed()->where('email', $email)->first();

        if ($existente !== null && $existente->rol !== Rol::Superadmin
            && ! $this->confirm("{$email} ya existe como {$existente->rol->value}. ¿Convertirlo en superadministrador (pierde su centro)?")) {
            return self::FAILURE;
        }

        $clave = Str::password(20, symbols: false);

        $usuario = $existente ?? new User(['email' => $email]);
        $usuario->forceFill([
            'name' => $existente?->name ?? (string) $this->option('nombre'),
            'rol' => Rol::Superadmin,
            'centro_id' => null,
            'password' => Hash::make($clave),
            'debe_cambiar_password' => false,
            'bloqueado_at' => null,
            'deleted_at' => null,
        ])->save();

        $this->info("Superadministrador listo: {$email}");
        $this->line("Contraseña (se muestra una sola vez): {$clave}");
        $this->line('Entra en /clinico/login y cámbiala en /clinico/cambiar-password.');

        return self::SUCCESS;
    }
}
