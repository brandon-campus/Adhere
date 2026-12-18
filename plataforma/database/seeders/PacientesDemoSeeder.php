<?php

namespace Database\Seeders;

use App\Enums\EstadoPaciente;
use App\Enums\EstadoToma;
use App\Enums\FormaFarmaceutica;
use App\Enums\OrigenToma;
use App\Enums\Profesion;
use App\Enums\Rol;
use App\Enums\TipoDocumentoLegal;
use App\Models\AvisoLegal;
use App\Models\Barrera;
use App\Models\Centro;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use App\Models\Paciente;
use App\Models\Pauta;
use App\Models\Toma;
use App\Models\TomaBarrera;
use App\Models\User;
use App\Services\MaterializadorDeTomas;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Centro, personal y 8 pacientes [DEMO] con 60 días de historial (PRD §8).
 * Datos ficticios: nunca usar datos reales de pacientes.
 */
class PacientesDemoSeeder extends Seeder
{
    public const PASSWORD_DEMO = 'Adhere-demo-2026';

    private const DIAS_HISTORIAL = 60;

    /**
     * Dosis ficticias de los pacientes de demostración.
     */
    private const DOSIS = ['Enalapril' => '20 mg', 'Amlodipino' => '10 mg', 'Losartán' => '50 mg', 'Atorvastatina' => '20 mg', 'Simvastatina' => '20 mg'];

    /**
     * Perfiles: adherencia al inicio (p0) y actual (p1), barreras habituales y medicación.
     *
     * @var list<array{codigo: string, medico: int, enfermedades: list<string>, barreras: list<string>, sin_registro_dias?: int, meds: list<array{farmaco: string, horas: list<string>, p0: float, p1: float, inventario: int|null, desde_dias?: int}>}>
     */
    private const PERFILES = [
        ['codigo' => 'PAC-TGN-001', 'medico' => 0, 'enfermedades' => ['hipertension'], 'barreras' => ['olvido-simple', 'fuera-de-casa'],
            'meds' => [['farmaco' => 'Enalapril', 'horas' => ['08:00', '20:00'], 'desde_dias' => 420, 'p0' => 0.9, 'p1' => 0.96, 'inventario' => 34]]],
        ['codigo' => 'PAC-TGN-002', 'medico' => 0, 'enfermedades' => ['hipertension', 'hipercolesterolemia'], 'barreras' => ['olvido-simple', 'efectos-adversos'],
            'meds' => [['farmaco' => 'Amlodipino', 'horas' => ['09:00'], 'desde_dias' => 700, 'p0' => 0.92, 'p1' => 0.86, 'inventario' => 20],
                ['farmaco' => 'Atorvastatina', 'horas' => ['21:00'], 'p0' => 0.9, 'p1' => 0.94, 'inventario' => 18]]],
        ['codigo' => 'PAC-TGN-003', 'medico' => 0, 'enfermedades' => ['hipercolesterolemia'], 'barreras' => ['efectos-adversos', 'sin-necesidad-o-cansancio', 'otras-enfermedades'],
            'meds' => [['farmaco' => 'Simvastatina', 'horas' => ['22:00'], 'p0' => 0.85, 'p1' => 0.6, 'inventario' => 12]]],
        ['codigo' => 'PAC-TGN-004', 'medico' => 0, 'enfermedades' => ['hipertension'], 'barreras' => ['olvido-simple'],
            'meds' => [['farmaco' => 'Losartán', 'horas' => ['08:30'], 'desde_dias' => 900, 'p0' => 0.95, 'p1' => 0.97, 'inventario' => 40]]],
        ['codigo' => 'PAC-TGN-005', 'medico' => 0, 'enfermedades' => ['hipertension', 'hipercolesterolemia'], 'barreras' => ['receta-farmacia-coste', 'olvido-simple'],
            'meds' => [['farmaco' => 'Enalapril', 'horas' => ['08:00'], 'p0' => 0.8, 'desde_dias' => 500, 'p1' => 0.85, 'inventario' => 25],
                ['farmaco' => 'Simvastatina', 'horas' => ['22:00'], 'p0' => 0.75, 'p1' => 0.7, 'inventario' => 9]]],
        ['codigo' => 'PAC-TGN-006', 'medico' => 0, 'enfermedades' => ['hipercolesterolemia'], 'barreras' => ['dudas-pauta-enfermedad', 'olvido-simple'],
            'meds' => [['farmaco' => 'Atorvastatina', 'horas' => ['21:00'], 'p0' => 0.82, 'p1' => 0.91, 'inventario' => 22]]],
        ['codigo' => 'PAC-TGN-007', 'medico' => 1, 'enfermedades' => ['hipertension'], 'barreras' => ['otras-enfermedades', 'sin-necesidad-o-cansancio', 'dificultad-toma'], 'sin_registro_dias' => 5,
            'meds' => [['farmaco' => 'Amlodipino', 'horas' => ['08:00'], 'p0' => 0.7, 'desde_dias' => 800, 'p1' => 0.5, 'inventario' => 6]]],
        ['codigo' => 'PAC-TGN-008', 'medico' => 1, 'enfermedades' => ['hipertension'], 'barreras' => ['receta-farmacia-coste', 'fuera-de-casa'],
            'meds' => [['farmaco' => 'Losartán', 'horas' => ['08:00', '20:00'], 'desde_dias' => 300, 'p0' => 0.88, 'p1' => 0.84, 'inventario' => 0]]],
    ];

    public function run(MaterializadorDeTomas $materializador): void
    {
        mt_srand(2026);

        $centro = Centro::query()->updateOrCreate(['codigo' => 'TGN'], ['nombre' => '[DEMO] Hospital de prueba', 'activo' => true]);

        User::query()->updateOrCreate(['email' => 'admin@adhere.demo'], [
            'name' => '[DEMO] Superadministrador', 'rol' => Rol::Superadmin, 'centro_id' => null,
            'password' => self::PASSWORD_DEMO, 'debe_cambiar_password' => false,
        ]);
        $medicos = collect([['medico@adhere.demo', '[DEMO] Dra. Demo'], ['medico2@adhere.demo', '[DEMO] Dr. Demo']])
            ->map(fn (array $datos): User => User::query()->updateOrCreate(['email' => $datos[0]], [
                'name' => $datos[1], 'rol' => Rol::Medico, 'profesion' => Profesion::Medicina, 'centro_id' => $centro->id,
                'password' => self::PASSWORD_DEMO, 'debe_cambiar_password' => false,
            ]));

        $enfermedades = Enfermedad::query()->pluck('id', 'slug');
        $barreras = Barrera::query()->pluck('id', 'slug');
        $aviso = AvisoLegal::vigente(TipoDocumentoLegal::Privacidad);
        $inicio = now()->subDays(self::DIAS_HISTORIAL)->startOfDay();

        foreach (self::PERFILES as $perfil) {
            $paciente = Paciente::query()->updateOrCreate(['codigo' => $perfil['codigo']], [
                'centro_id' => $centro->id,
                'medico_id' => $medicos[$perfil['medico']]->id,
                'estado' => EstadoPaciente::Activo,
                'vinculado_at' => $inicio,
                'pin_hash' => '1234',
            ]);
            $paciente->enfermedades()->sync(array_map(fn (string $slug): int => $enfermedades[$slug], $perfil['enfermedades']));
            $paciente->consentimientos()->firstOrCreate(['aviso_legal_id' => $aviso->id], ['aceptado_at' => $inicio]);

            if ($paciente->tratamientos()->exists()) {
                continue;
            }

            foreach ($perfil['meds'] as $med) {
                $tratamiento = $paciente->tratamientos()->create([
                    'farmaco_id' => Farmaco::query()->where('nombre_comercial', $med['farmaco'])->value('id'),
                    'concentracion' => self::DOSIS[$med['farmaco']],
                    'forma_farmaceutica' => FormaFarmaceutica::Comprimido,
                    'cantidad' => 1,
                    'unidad' => 'comprimido',
                    'inventario' => $med['inventario'],
                ]);
                $pauta = Pauta::query()->create([
                    'tratamiento_id' => $tratamiento->id,
                    'horas' => $med['horas'],
                    'dias' => [1, 2, 3, 4, 5, 6, 7],
                    // Fecha de inicio real del tratamiento (puede ser anterior al historial simulado).
                    'inicio' => now()->subDays($med['desde_dias'] ?? self::DIAS_HISTORIAL)->toDateString(),
                ]);

                $materializador->materializar($pauta, $inicio, now());
                $this->simularHistorial($tratamiento->tomas()->orderBy('programada_para')->get(), $paciente, $med, $perfil, $barreras->all());
            }
        }

        $this->codigosSinCanjear($centro, $medicos->first(), $enfermedades->all());

        $materializador->materializarHorizonte();
    }

    /**
     * Códigos generados por el profesional y todavía no usados en la app, para probar el onboarding:
     * PAC-TGN-009 con enfermedad y medicación precargadas, PAC-TGN-010 sin precarga.
     *
     * @param  array<string, int>  $enfermedades
     */
    private function codigosSinCanjear(Centro $centro, User $medico, array $enfermedades): void
    {
        $conPrecarga = Paciente::query()->updateOrCreate(['codigo' => 'PAC-TGN-009'], [
            'centro_id' => $centro->id, 'medico_id' => $medico->id, 'estado' => EstadoPaciente::Pendiente,
        ]);
        $conPrecarga->enfermedades()->sync([$enfermedades['hipertension']]);
        $conPrecarga->tratamientos()->firstOrCreate(
            ['farmaco_id' => Farmaco::query()->where('nombre_comercial', 'Enalapril')->value('id')],
            ['concentracion' => self::DOSIS['Enalapril'], 'forma_farmaceutica' => FormaFarmaceutica::Comprimido, 'cantidad' => 1, 'unidad' => 'comprimido'],
        );

        Paciente::query()->updateOrCreate(['codigo' => 'PAC-TGN-010'], [
            'centro_id' => $centro->id, 'medico_id' => $medico->id, 'estado' => EstadoPaciente::Pendiente,
        ]);
    }

    /**
     * Asigna un estado a cada toma pasada siguiendo una rampa de adherencia p0 → p1.
     *
     * @param  Collection<int, Toma>  $tomas
     * @param  array{p0: float, p1: float}  $med
     * @param  array{barreras: list<string>, sin_registro_dias?: int}  $perfil
     * @param  array<string, int>  $barreras
     */
    private function simularHistorial($tomas, Paciente $paciente, array $med, array $perfil, array $barreras): void
    {
        $limiteSinRegistro = now()->subDays($perfil['sin_registro_dias'] ?? 0)->startOfDay();

        foreach ($tomas as $toma) {
            if ($toma->programada_para->isFuture()) {
                continue;
            }

            $progreso = 1 - $toma->programada_para->diffInDays(now()) / self::DIAS_HISTORIAL;
            $probabilidad = $med['p0'] + ($med['p1'] - $med['p0']) * $progreso;
            $azar = mt_rand() / mt_getrandmax();

            if (isset($perfil['sin_registro_dias']) && $toma->programada_para->greaterThanOrEqualTo($limiteSinRegistro)) {
                $toma->update(['estado' => EstadoToma::SinRegistro]);

                continue;
            }

            if ($azar < $probabilidad) {
                $toma->update([
                    'estado' => EstadoToma::Tomada,
                    'registrada_en' => $toma->programada_para->copy()->addMinutes(mt_rand(0, 50)),
                    'origen' => OrigenToma::App,
                    'registrada_por_type' => $paciente->getMorphClass(),
                    'registrada_por_id' => $paciente->id,
                ]);
            } elseif (mt_rand(0, 100) < 65) {
                $toma->update([
                    'estado' => EstadoToma::NoTomada,
                    'registrada_en' => $toma->programada_para->copy()->addMinutes(mt_rand(5, 90)),
                    'origen' => OrigenToma::App,
                    'registrada_por_type' => $paciente->getMorphClass(),
                    'registrada_por_id' => $paciente->id,
                ]);
                TomaBarrera::query()->create([
                    'toma_id' => $toma->id,
                    'barrera_id' => $barreras[$perfil['barreras'][array_rand($perfil['barreras'])]],
                ]);
            } else {
                $toma->update(['estado' => EstadoToma::SinRegistro]);
            }
        }
    }
}
