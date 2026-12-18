<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Instalación limpia: solo los catálogos (fármacos, barreras, enfermedades, contenidos y aviso legal),
     * que hacen falta para que un paciente pueda registrarse hasta que Adhere cargue los definitivos.
     * No crea centros, profesionales ni pacientes. El primer superadministrador se crea con
     * `php artisan adhere:crear-superadmin correo@ejemplo.com`.
     *
     * Datos de demostración (centro, médicos y pacientes [DEMO]), solo para desarrollo:
     * `php artisan db:seed --class=PacientesDemoSeeder`
     */
    public function run(): void
    {
        $this->call([
            CatalogoDemoSeeder::class,
            TextosLegalesSeeder::class,
            BarrerasSeeder::class,
            BarrerasDetalleSeeder::class,
            InformacionClinicaSeeder::class,
        ]);
    }
}
