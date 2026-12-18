<?php

namespace Database\Seeders;

use App\Enums\TipoDocumentoLegal;
use App\Models\AvisoLegal;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use Illuminate\Database\Seeder;

/**
 * Catálogos base: enfermedades, fármacos sin información validada todavía y aviso legal.
 * Los textos marcados [DEMO] están pendientes de Adhere (PRD §0.3). La información clínica ya
 * validada (contenidos de "Mi enfermedad" y fichas de fármacos) está en InformacionClinicaSeeder.
 */
class CatalogoDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->enfermedades();
        $this->farmacos();
        $this->avisoLegal();
    }

    private function enfermedades(): void
    {
        foreach ([
            ['hipertension', 'Hipertensión', 'Hipertensió', 'Hypertension', true],
            ['hipercolesterolemia', 'Hipercolesterolemia', 'Hipercolesterolèmia', 'Hypercholesterolaemia', true],
            ['diabetes', 'Diabetes', 'Diabetis', 'Diabetes', false],
            ['epoc', 'EPOC', 'MPOC', 'COPD', false],
        ] as $orden => [$slug, $es, $ca, $en, $activa]) {
            Enfermedad::query()->updateOrCreate(['slug' => $slug], [
                'nombre' => ['es' => $es, 'ca' => $ca, 'en' => $en],
                'activa' => $activa,
                'orden' => $orden,
            ]);
        }
    }

    private function farmacos(): void
    {
        $enfermedades = Enfermedad::query()->pluck('id', 'slug');

        foreach ([
            ['Simvastatina', '20 mg', 'hipercolesterolemia'],
        ] as [$nombre, $concentracion, $enfermedad]) {
            $texto = fn (string $seccion): array => ['es' => "[DEMO] Texto pendiente de validar sobre {$seccion} {$nombre}."];

            $farmaco = Farmaco::query()->updateOrCreate(['nombre_comercial' => $nombre], [
                'principio_activo' => $nombre,
                'concentracion' => $concentracion,
                'unidades' => ['comprimido'],
                'para_que_sirve' => $texto('para qué sirve'),
                'si_no_lo_tomo' => $texto('qué ocurre si no se toma'),
                'como_se_administra' => $texto('cómo se administra'),
                'efectos_secundarios' => $texto('los efectos secundarios de'),
                'otras_formas' => $texto('otras formas farmacéuticas de'),
                'dosis_olvidada' => $texto('qué hacer si se olvida una dosis de'),
                'fuente' => '[DEMO] Fuente pendiente de indicar por Adhere',
                'revisado_at' => '2026-10-30',
                'activo' => true,
            ]);
            $farmaco->enfermedades()->sync([$enfermedades[$enfermedad]]);
        }
    }

    private function avisoLegal(): void
    {
        // firstOrCreate: al repetir el seeder no debe volver a ser la versión vigente.
        AvisoLegal::query()->firstOrCreate(['tipo' => TipoDocumentoLegal::Privacidad, 'version' => '[DEMO] v0.1'], [
            'contenido' => ['es' => implode("\n\n", [
                '**Responsable del tratamiento:** [DEMO] Pendiente de definir por Adhere y las instituciones del estudio.',
                '**Finalidad:** [DEMO] Estudio piloto de apoyo a la adherencia terapéutica.',
                '**Datos que se tratan:** [DEMO] Código de paciente, enfermedades, medicación, horarios y registros de tomas, motivos por los que no se toma la medicación, preferencias de la aplicación e idioma. Tu nombre se guarda solo en tu dispositivo.',
                '**Plazo de conservación:** [DEMO] Los datos se eliminan o anonimizan al finalizar el plazo establecido para el estudio.',
                '**Base legal:** [DEMO] Consentimiento explícito, conforme al RGPD (UE 2016/679) y a la LOPDGDD 3/2018.',
            ])],
            'publicado_at' => now(),
        ]);
    }
}
