<?php

namespace Database\Seeders;

use App\Enums\DimensionOms;
use App\Enums\MenuBarrera;
use App\Models\Barrera;
use Illuminate\Database\Seeder;

/**
 * Catálogo de barreras de Adhere ("Detección de barreras de OMS.xlsx"): 27 subbarreras con su dimensión y la
 * intervención para el paciente, más las opciones de "No la tomé" que agrupan varias subbarreras.
 * Solo crea las que faltan: no pisa lo que se edite en administración.
 * La sugerencia para el facultativo queda vacía hasta que Adhere entregue el texto validado.
 */
class BarrerasSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->catalogo() as $orden => [$codigo, $slug, $dimension, $nombre, $recomendacion]) {
            [$menu, $posicion, $texto] = $this->opciones()[$slug] ?? [null, 100 + $orden, $nombre];

            Barrera::query()->firstOrCreate(['slug' => $slug], [
                'codigo' => $codigo,
                'nombre' => $nombre,
                'dimension_oms' => $dimension,
                'texto' => ['es' => $texto],
                'recomendacion' => $recomendacion === null ? null : ['es' => $recomendacion],
                'menu' => $menu,
                'orden' => $posicion,
                'activa' => true,
            ]);
        }
    }

    /**
     * Textos de la pantalla "¿Por qué no la has tomado?" (documento de Paula, diciembre 2026).
     *
     * @return array<string, array{0: MenuBarrera, 1: int, 2: string}>
     */
    private function opciones(): array
    {
        return [
            'olvido-simple' => [MenuBarrera::Principal, 1, 'Me olvidé o se me pasó'],
            'fuera-de-casa' => [MenuBarrera::Principal, 2, 'No la tenía a mano (fuera de casa o de viaje)'],
            'dificultad-toma' => [MenuBarrera::Principal, 3, 'Me cuesta tomarla (dificultad para tragar/sabor)'],
            // [A CONFIRMAR] Mezcla efectos reales (3.1, tratamiento) y miedo (2.1, paciente): se guarda como 3.1.
            'efectos-adversos' => [MenuBarrera::Principal, 4, 'Me sienta mal o me preocupa'],
            'sin-necesidad-o-cansancio' => [MenuBarrera::Principal, 5, 'No veo necesidad o estoy cansado'],
            'dudas-pauta-enfermedad' => [MenuBarrera::Otro, 6, 'Dudas pauta o enfermedad'],
            'receta-farmacia-coste' => [MenuBarrera::Otro, 7, 'Problema con receta, farmacia o coste'],
            'otras-enfermedades' => [MenuBarrera::Otro, 8, 'Otras enfermedades o urgencias'],
        ];
    }

    /**
     * @return list<array{0: string, 1: string, 2: DimensionOms, 3: string, 4: string|null}>
     */
    private function catalogo(): array
    {
        $paciente = DimensionOms::Paciente;
        $tratamiento = DimensionOms::Tratamiento;
        $enfermedad = DimensionOms::Enfermedad;
        $socioeconomica = DimensionOms::Socioeconomica;
        $sistema = DimensionOms::Sistema;

        return [
            ['1.1', 'no-entiende-dosis', $paciente, 'No entiende la dosis', "Es normal tener dudas con la pauta. Puedes revisar tu dosis exacta en la pestaña 'Mi Tratamiento' o consultarlo con tu farmacia."],
            ['1.2', 'no-entiende-duracion', $paciente, 'No entiende la duración del tratamiento', 'Algunos tratamientos son continuos aunque no notes síntomas. Revisa la duración prevista en tu ficha antes de suspenderla por tu cuenta.'],
            ['1.3', 'desconoce-para-que-sirve', $paciente, 'Desconoce para qué sirve el fármaco', 'Entender por qué tomas cada medicamento ayuda mucho. En tu perfil tienes una ficha sencilla con la función de cada fármaco.'],
            ['1.4', 'no-sabe-administrarlo', $paciente, 'No sabe cómo administrarlo bien', 'Aprende a administrar correctamente tu medicación paso a paso con este vídeo guía de 1 minuto.'],
            ['1.5', 'dificultad-toma', $paciente, 'Dificultad física de toma o deglución', 'Si te cuesta tragarla o manipular el envase, no la partas ni tritures sin consultar. Tu farmacia puede valorar otro formato más fácil de tomar.'],
            ['1.6', 'olvido-simple', $paciente, 'Olvido simple / Despiste puntual', 'Si olvidas una dosis, prueba a vincularla a una rutina diaria fija como el desayuno o lavarte los dientes.'],
            ['1.7', 'horarios-irregulares', $paciente, 'Horarios irregulares / Ritmo de vida caótico', 'Cuando tus horarios cambian, las alarmas fijas dejan de funcionar. Prueba a poner la medicación en un lugar o acción que siempre hagas. Como, por ejemplo, al lado de las llaves para salir de casa.'],
            ['1.8', 'polimedicacion', $paciente, 'Confusión / Olvido por polimedicación', 'Marcar cada toma en Adhere al instante evita dudas o duplicidades. Además, tu farmacia puede prepararte un pastillero semanal (SPD). También podemos repasar para qué es cada medicación juntos.'],
            ['1.9', 'fuera-de-casa', $paciente, 'Viajes / Cambios de entorno o fuera de casa', 'Estar fuera de tu entorno habitual es la causa más común de saltarse tomas. Lleva siempre un pequeño pastillero de emergencia en el bolso o mochila.'],
            ['2.1', 'miedo-efectos', $paciente, 'Miedo anticipado a efectos secundarios (Creencias)', 'Entendemos que te preocupen los efectos secundarios. Ten en cuenta que la mayoría de los pacientes lo tolera bien y tu riesgo baja mucho con la medicación. Si lo tomas y te notas algún síntoma, puedes decírmelo.'],
            ['2.2', 'miedo-dependencia', $paciente, 'Miedo a la dependencia / tolerancia (Creencias)', 'Este medicamento no genera adicción física; actúa regulando lo que tu cuerpo necesita ahora. Si en el futuro puede reducirse, tu médico lo hará de forma gradual.'],
            ['2.3', 'falta-eficacia', $paciente, 'Percepción de falta de eficacia / beneficio', 'Algunos tratamientos tardan semanas en mostrar su efecto completo, o protegen por dentro sin que notes un cambio físico inmediato.'],
            ['2.4', 'ya-estoy-bien', $paciente, "Negación / Sensación de 'ya estoy bien'", 'Sentirte bien es la mejor señal de que el tratamiento está funcionando. Si la dejas ahora, los valores o síntomas pueden volver a subir y causarte problemas en el futuro.'],
            ['2.5', 'fatiga-terapeutica', $paciente, 'Fatiga terapéutica / Hartazgo de medicación', 'Es normal sentir cansancio tras tanto tiempo tomando medicación y cuidándote. Si el problema es que hay mucha medicación podemos valorar simplificar las tomas.'],
            ['2.6', 'bajo-animo', $paciente, 'Bajo estado de ánimo / Apatía', 'Cuando el ánimo baja, cuidar de uno mismo cuesta el doble. Recuerda que no estás solo; si este desánimo lleva días, coméntalo con algún conocido o con tu profesional sanitario.'],
            ['2.7', 'rechazo-general', $paciente, 'Rechazo general / Preferencia por alternativas naturales', 'Los hábitos saludables son pilares clave, pero tu medicación es necesaria y trabaja para protegerte.'],
            ['3.1', 'efectos-adversos', $tratamiento, 'Efectos adversos reales experimentados', 'Gracias por avisarnos. A veces basta con cambiar la hora o tomarla con comida para aliviarlo. Si el malestar persiste, avísame.'],
            ['3.2', 'regimen-complejo', $tratamiento, 'Complejidad del régimen posológico', 'Cuando una pauta es muy exigente cuesta cumplirla. Dime qué soluciones te parecen mejor (cambiar la hora, cambiar la forma farmacéutica, unir varios fármacos en uno...).'],
            ['3.3', 'formato-almacenamiento', $tratamiento, 'Incomodidad del formato / Almacenamiento', 'Los medicamentos que requieren frío o formatos líquidos complican el día a día. Consulta en tu farmacia trucos de transporte o conservación.'],
            ['4.1', 'asintomatica', $enfermedad, 'Enfermedad asintomática (falta de señal física)', 'Las condiciones silenciosas como la hipertensión o el colesterol no avisan con dolor pero causan un daño a largo plazo que sí te afectará. Tu medicación actúa como un escudo preventivo diario.'],
            ['4.2', 'otras-enfermedades', $enfermedad, 'Interferencia por otras patologías agudas', 'Cuando surge un problema de salud puntual es normal que la rutina se altere. Si tienes vómitos o fiebre, consulta en tu farmacia cómo retomar las tomas.'],
            ['5.1', 'falta-suministro', $socioeconomica, 'Falta de suministro / Acceso a farmacia', 'Recuerda renovar tu receta antes de fin de mes. Si hay desabastecimiento, tu farmacia puede buscar una sustitución equivalente.'],
            ['5.2', 'coste', $socioeconomica, 'Coste elevado / Dificultad económica', 'El coste nunca debería obligarte a espaciar tu tratamiento. Existen medicamentos genéricos equivalentes más económicos; consúltalo en tu farmacia.'],
            ['5.3', 'estigma', $socioeconomica, 'Estigma o vergüenza en entorno laboral/social', 'Es habitual sentir reparo al medicarse delante de otras personas. ¿Podrías buscar algún sitio donde tomarla? O podemos revisar si tu pauta permite mover esa toma a una hora tranquila en casa.'],
            ['5.4', 'falta-apoyo', $socioeconomica, 'Falta de apoyo familiar o de cuidador', 'Gestionar la salud en solitario requiere un extra de organización y esfuerzo. Nosotros te acompañamos cada día y puedes vincular a un familiar si quieres apoyo extra. ¿En qué necesitas ayuda exactamente?'],
            ['6.1', 'falta-confianza', $sistema, 'Falta de confianza en el médico o sistema', 'Sentir confianza en quien te trata es fundamental. Puedes resolver tus dudas con tu farmacéutico comunitario, preparar preguntas para tu próxima consulta o en última instancia pedir un cambio de profesional sanitario.'],
            ['6.2', 'falta-seguimiento', $sistema, 'Falta de seguimiento o revisión clínica', 'Las revisiones periódicas son clave para confirmar que todo va bien.'],

            // Opciones de "No la tomé" que agrupan varias subbarreras.
            ['2.3-2.5', 'sin-necesidad-o-cansancio', $paciente, 'No ve necesidad o está cansado', null],
            ['1.1-1.4', 'dudas-pauta-enfermedad', $paciente, 'Dudas sobre la pauta o la enfermedad', null],
            ['5.1-5.2', 'receta-farmacia-coste', $socioeconomica, 'Problema con receta, farmacia o coste', null],
        ];
    }
}
