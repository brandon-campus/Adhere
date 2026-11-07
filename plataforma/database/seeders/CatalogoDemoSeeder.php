<?php

namespace Database\Seeders;

use App\Enums\DimensionOms;
use App\Models\AvisoLegal;
use App\Models\Barrera;
use App\Models\Contenido;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use Illuminate\Database\Seeder;

/**
 * Catálogos [DEMO]: enfermedades, barreras, fármacos, contenidos y aviso legal.
 * Ningún texto clínico es real; Adhere entregará el contenido validado (PRD §0.3).
 */
class CatalogoDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->enfermedades();
        $this->barreras();
        $this->farmacos();
        $this->contenidos();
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

    private function barreras(): void
    {
        $demo = fn (string $texto): array => ['es' => "[DEMO] {$texto}"];

        foreach ([
            ['olvido', DimensionOms::Paciente, 'Me olvidé', true, 'Revisar con el paciente los horarios de las alarmas y asociar la toma a una rutina diaria.'],
            ['no-necesito', DimensionOms::Paciente, 'No creo que la necesite', false, 'Reforzar la información sobre el objetivo del tratamiento crónico.'],
            ['efectos', DimensionOms::Tratamiento, 'Me sienta mal o tengo efectos secundarios', true, 'Valorar los efectos adversos referidos y la posibilidad de ajustar el tratamiento.'],
            ['tragar', DimensionOms::Tratamiento, 'Me cuesta tragarla', false, 'Valorar formas farmacéuticas alternativas.'],
            ['sabor', DimensionOms::Tratamiento, 'No me gusta el sabor', false, 'Valorar formas farmacéuticas alternativas.'],
            ['me-encuentro-bien', DimensionOms::Enfermedad, 'Me encuentro bien, no noto síntomas', true, 'Explicar que la ausencia de síntomas no indica que el tratamiento deba suspenderse.'],
            ['sin-receta', DimensionOms::Sistema, 'No tenía receta', false, 'Revisar la vigencia de la receta electrónica.'],
            ['dudas', DimensionOms::Sistema, 'Tengo dudas y no pude consultar', true, 'Programar una consulta para resolver las dudas sobre el tratamiento.'],
            ['se-acabo', DimensionOms::Socioeconomica, 'Se me acabó y no pude comprarla', true, 'Revisar la dispensación y valorar derivación a trabajo social.'],
            ['fuera-casa', DimensionOms::Socioeconomica, 'No estaba en casa', true, 'Recomendar llevar una dosis de reserva fuera de casa.'],
        ] as $orden => [$slug, $dimension, $texto, $simple, $sugerencia]) {
            Barrera::query()->updateOrCreate(['slug' => $slug], [
                'dimension_oms' => $dimension,
                'texto' => ['es' => $texto],
                'recomendacion' => $demo('Recomendación pendiente de validar por Adhere.'),
                'sugerencia_medico' => $demo($sugerencia),
                'en_vista_simple' => $simple,
                'orden' => $orden,
                'activa' => true,
            ]);
        }
    }

    private function farmacos(): void
    {
        $enfermedades = Enfermedad::query()->pluck('id', 'slug');

        foreach ([
            ['Enalapril', '10 mg', 'hipertension'],
            ['Amlodipino', '5 mg', 'hipertension'],
            ['Losartán', '50 mg', 'hipertension'],
            ['Atorvastatina', '20 mg', 'hipercolesterolemia'],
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

    private function contenidos(): void
    {
        foreach (Enfermedad::query()->activas()->get() as $enfermedad) {
            $nombre = $enfermedad->getTranslation('nombre', 'es');

            Contenido::query()->updateOrCreate(['enfermedad_id' => $enfermedad->id, 'orden' => 0], [
                'tipo' => 'video',
                'titulo' => ['es' => "¿Qué es la {$nombre}?"],
                'cuerpo' => ['es' => '[DEMO] Vídeo pendiente de Adhere.'],
                'url' => null,
                'activo' => true,
            ]);
            Contenido::query()->updateOrCreate(['enfermedad_id' => $enfermedad->id, 'orden' => 1], [
                'tipo' => 'texto',
                'titulo' => ['es' => '¿A qué parte de mi cuerpo afecta?'],
                'cuerpo' => ['es' => '[DEMO] Texto pendiente de validar por Adhere.'],
                'activo' => true,
            ]);
        }
    }

    private function avisoLegal(): void
    {
        AvisoLegal::query()->updateOrCreate(['version' => '[DEMO] v0.1'], [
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
