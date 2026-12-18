<?php

namespace Database\Seeders;

use App\Enums\TipoNoAdherencia;
use App\Models\Barrera;
use Illuminate\Database\Seeder;

/**
 * Columnas del Excel "Detección de barreras de OMS" que completan el catálogo de `BarrerasSeeder`: tipo de no
 * adherencia, frases de ejemplo y palabras clave. Solo rellena los campos vacíos: no pisa lo editado.
 * Va aparte porque `BarrerasSeeder` también corre en una migración anterior a estas columnas.
 */
class BarrerasDetalleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->detalle() as [$codigo, $tipo, $frases, $palabras]) {
            $barrera = Barrera::query()->where('codigo', $codigo)->first();

            if ($barrera === null) {
                continue;
            }

            $barrera->tipo_no_adherencia ??= $tipo;
            $barrera->frases_ejemplo ??= $frases;
            $barrera->palabras_clave ??= $palabras;
            $barrera->save();
        }
    }

    /**
     * @return list<array{0: string, 1: TipoNoAdherencia, 2: string|null, 3: string|null}>
     */
    private function detalle(): array
    {
        $intencional = TipoNoAdherencia::Intencional;
        $noIntencional = TipoNoAdherencia::NoIntencional;

        return [
            ['1.1', $noIntencional, '"No entiendo cuánto me toca", "¿Eran una o dos pastillas?", "No me acuerdo de la dosis", "Me lío con los miligramos"', 'dosis, cuántas, miligramos, partir, mitad, cantidad'],
            ['1.2', $noIntencional, '"¿Hasta cuándo tengo que tomar esto?", "No sé si ya puedo dejarla", "¿Esto es para siempre o solo unos días?"', 'hasta cuándo, duración, para siempre, dejarla, terminar, cuánto tiempo'],
            ['1.3', $noIntencional, '"No sé para qué me mandaron esta pastilla", "¿Esto qué me cura?", "Tengo tantas que no sé cuál es para la tensión"', 'para qué sirve, qué hace, qué cura, no sé cuál es, función'],
            ['1.4', $noIntencional, '"No sé cómo usar este inhalador", "¿Se toma en ayunas o con comida?", "No sé dónde pincharme", "¿Se disuelve o se traga?"', 'cómo se toma, inhalador, pinchar, ayunas, comida, disolver, administrar'],
            ['1.5', $noIntencional, '"La pastilla es enorme y me atraganto", "No puedo tragar cápsulas", "Me tiembla el pulso para pincharme", "No puedo abrir el blíster"', 'tragar, enorme, atraganto, pincharme, pulso, blíster, abrir, arcadas'],
            ['1.6', $noIntencional, '"Se me ha pasado por completo", "Hoy se me olvidó", "Con las prisas de la mañana ni me acordé", "Se me fue el santo al cielo"', 'olvidé, olvidó, se me pasó, despiste, no me acordé, prisas'],
            ['1.7', $noIntencional, '"Los fines de semana me descontrolo", "Trabajo a turnos y cada semana como a una hora", "Con los niños y el trabajo voy loco"', 'turnos, fin de semana, horarios, descontrol, trabajo, caos, rutina'],
            ['1.8', $noIntencional, '"Tomo tantas pastillas que ya no sé si me la he tomado", "Me hago un lío con tantas cajas", "Por la mañana son 7 pastillas y alguna se me escapa"', 'tantas pastillas, lío, cajas, polimedicación, no sé si ya la tomé, repetir'],
            ['1.9', $noIntencional, '"Me fui de viaje y me dejé el pastillero", "Estoy fuera de casa todo el día", "No la llevaba en el bolso"', 'viaje, fuera de casa, bolso, dejé en casa, vacaciones, vuelo, no la tenía cerca'],
            ['2.1', $intencional, '"Creo que me da miedo tomarla", "He leído el prospecto y me asusta", "Me da miedo que me destroce el estómago"', 'me da miedo, asusta, prospecto, pánico, temor, preocupado, sienta fatal'],
            ['2.2', $intencional, '"No quiero engancharme a las pastillas", "Me da miedo crear dependencia", "No quiero depender de química toda la vida"', 'engancharme, dependencia, adicción, tolerancia, depender, química'],
            ['2.3', $intencional, '"No noto ninguna mejora", "Sigo igual que antes de tomarla", "Esto no me hace nada", "Llevo dos semanas y no veo resultados"', 'no noto mejora, sigo igual, no me hace nada, no sirve, no veo resultados'],
            ['2.4', $intencional, '"Me encuentro fenomenal, ya no la necesito", "No estoy enfermo", "Hoy me siento bien así que me la salto", "Creo que ya me he curado"', 'me encuentro bien, ya no la necesito, no estoy enfermo, curado, me siento bien'],
            ['2.5', $intencional, '"Estoy harto de tantas pastillas", "Me cansa tener que estar pendiente cada día", "Hoy necesito un descanso de medicación"', 'harto, cansado, saturado, descanso, aburrido, agobiado, todos los días'],
            ['2.6', $intencional, '"Hoy no tengo fuerzas ni para levantarme a por la pastilla", "Me da igual todo", "Estoy muy bajo de ánimo y no me apetece cuidarme"', 'sin fuerzas, me da igual, bajo de ánimo, triste, deprimido, apatía, no me apetece'],
            ['2.7', $intencional, '"No quiero tomar medicamentos", "Prefiero curarme con cosas naturales o dieta", "No creo en las pastillas"', 'no quiero tomar, naturales, hierbas, dieta, no creo en pastillas, rechazo'],
            ['3.1', $intencional, '"Me sienta fatal al estómago", "Me da mucho mareo y sueño", "Desde que la tomo tengo náuseas", "Me ha salido un sarpullido"', 'me sienta mal, mareo, náuseas, dolor de estómago, diarrea, sueño, sarpullido, vómitos'],
            ['3.2', $noIntencional, '"Son demasiadas tomas al día", "Tener que esperar 30 minutos antes de desayunar es imposible", "Es un lío de horarios"', 'demasiadas tomas, esperar 30 minutos, horarios difíciles, complejo, muchas veces'],
            ['3.3', $noIntencional, '"Como tiene que estar en la nevera fuera de casa no puedo", "El jarabe es un engorro para llevarlo", "Mancha mucho la crema"', 'nevera, frío, jarabe, crema, engorro, incómodo de llevar'],
            ['4.1', $intencional, '"Como la tensión o el colesterol no duelen, no lo veo urgente", "No tengo ningún síntoma", "Si no me duele nada, cuesta acordarse"', 'no duele, sin síntomas, silenciosa, no noto nada'],
            ['4.2', $noIntencional, '"Hoy estoy con gripe o vómitos y no me he tomado lo demás", "Tuve urgencias y se descontroló todo"', 'gripe, vómitos, fiebre, urgencias, otra enfermedad, ingreso, dolor agudo'],
            ['5.1', $noIntencional, '"Se me ha acabado la caja y no pude ir a la farmacia", "Fui y estaba agotado", "No tenía receta electrónica activa"', 'se me acabó, agotado, desabastecido, receta caducada, ir a la farmacia, sin stock'],
            ['5.2', $noIntencional, '"Este mes no me llega para pagar todas las recetas", "Es muy caro y lo estoy espaciando para que dure"', 'caro, dinero, pagar, no puedo permitirme, coste, económico, espaciar'],
            ['5.3', $intencional, '"Estaba con compañeros de trabajo y me daba corte sacarla", "No quiero que me vean tomando pastillas en la oficina", "Me da vergüenza"', 'vergüenza, corte, compañeros, oficina, trabajo, reunión, en público, que me vean'],
            ['5.4', $noIntencional, '"Vivo solo y nadie me ayuda a organizarme", "Mi hijo no vino hoy a prepararme el pastillero"', 'vivo solo, nadie me ayuda, cuidador, no tengo quien, organizarme solo'],
            ['6.1', $intencional, '"No me fío mucho de este médico", "Cada médico me dice una cosa distinta", "Siento que no me escuchan"', 'no me fío, médico, doctor, cada uno dice una cosa, no me escuchan, desconfianza'],
            ['6.2', $noIntencional, '"Llevo años tomando esto y nadie me lo revisa", "Tengo cita dentro de 6 meses y no sé si seguir"', 'nadie me revisa, cita, 6 meses, analítica, control, seguimiento, receta bloqueada'],

            // Opciones de "No la tomé" que agrupan subbarreras: todas las de cada grupo comparten tipo.
            ['2.3-2.5', $intencional, null, null],
            ['1.1-1.4', $noIntencional, null, null],
            ['5.1-5.2', $noIntencional, null, null],
        ];
    }
}
