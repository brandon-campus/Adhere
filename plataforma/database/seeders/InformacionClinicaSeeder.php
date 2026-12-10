<?php

namespace Database\Seeders;

use App\Enums\TipoContenido;
use App\Models\Contenido;
use App\Models\Enfermedad;
use App\Models\Farmaco;
use Illuminate\Database\Seeder;

/**
 * Información clínica validada por Adhere (Paula García Martínez, 10/12/2026): apartados de
 * "Mi enfermedad" de Hipertensión e Hipercolesterolemia y fichas de sus fármacos.
 * Solo en castellano: las traducciones al catalán y al inglés quedan pendientes de Adhere.
 * Se puede volver a ejecutar: actualiza los registros en lugar de duplicarlos.
 */
class InformacionClinicaSeeder extends Seeder
{
    private const REVISADO = '2026-12-10';

    public function run(): void
    {
        $enfermedades = Enfermedad::query()->whereIn('slug', ['hipertension', 'hipercolesterolemia'])->get()->keyBy('slug');

        foreach ($this->contenidos() as $slug => $apartados) {
            $this->guardarContenidos($enfermedades[$slug], $apartados);
        }

        foreach ($this->farmacos() as $nombre => $ficha) {
            $this->guardarFarmaco($nombre, $ficha, $enfermedades[$ficha['enfermedad']]);
        }
    }

    /**
     * @param  list<array{0: string, 1: string}>  $apartados  [título, texto]
     */
    private function guardarContenidos(Enfermedad $enfermedad, array $apartados): void
    {
        foreach ($apartados as $orden => [$titulo, $texto]) {
            Contenido::query()->updateOrCreate(['enfermedad_id' => $enfermedad->id, 'orden' => $orden], [
                'tipo' => TipoContenido::Texto,
                'titulo' => ['es' => $titulo],
                'cuerpo' => ['es' => $texto],
                'url' => null,
                'activo' => true,
            ]);
        }

        // Los contenidos provisionales ([DEMO]) de la enfermedad dejan de tener sentido.
        Contenido::query()
            ->where('enfermedad_id', $enfermedad->id)
            ->where('cuerpo->es', 'like', '[DEMO]%')
            ->delete();
    }

    /**
     * @param  array{enfermedad: string, para_que_sirve: string, si_no_lo_tomo: string, como_se_administra: string, efectos_secundarios: string, otras_formas: string, dosis_olvidada: string}  $ficha
     */
    private function guardarFarmaco(string $nombre, array $ficha, Enfermedad $enfermedad): void
    {
        $farmaco = Farmaco::query()->updateOrCreate(['nombre_comercial' => $nombre], [
            'principio_activo' => $nombre,
            'unidades' => ['comprimido'],
            'para_que_sirve' => ['es' => $ficha['para_que_sirve']],
            'si_no_lo_tomo' => ['es' => $ficha['si_no_lo_tomo']],
            'como_se_administra' => ['es' => $ficha['como_se_administra']],
            'efectos_secundarios' => ['es' => $ficha['efectos_secundarios']],
            'otras_formas' => ['es' => $ficha['otras_formas']],
            'dosis_olvidada' => ['es' => $ficha['dosis_olvidada']],
            'fuente' => null,
            'revisado_at' => self::REVISADO,
            'pendiente_revision' => false,
            'activo' => true,
        ]);

        $farmaco->enfermedades()->sync([$enfermedad->id]);
    }

    /**
     * @return array<string, list<array{0: string, 1: string}>>
     */
    private function contenidos(): array
    {
        return [
            'hipertension' => [
                ['¿Qué es?', <<<'TXT'
                    El corazón ejerce una presión sobre las arterias (vasos sanguíneos) para que éstas conduzcan la sangre hacia los diferentes órganos del cuerpo.

                    De la tensión arterial hay dos valores. El primero es la tensión sistólica y corresponde al momento en que el corazón se contrae o late. El segundo, la tensión diastólica, representa la presión ejercida sobre los vasos cuando el corazón se relaja entre un latido y otro.

                    La hipertensión es la elevación de estos niveles de presión arterial (>140/90 mmHg) de forma continua o sostenida.

                    Fuente: OMS
                    TXT],
                ['¿Qué es importante saber?', <<<'TXT'
                    La mayoría de personas con hipertensión no tienen síntomas, por lo que puedes darle menos importancia, pero daña tu cuerpo de manera silenciosa.

                    Tener la tensión arterial máxima o mínima alta y la otra baja también es malo.

                    Aunque la presión arterial se haya normalizado no hay que dejar de tomar la medicación nunca porque no cura la hipertensión, solo la mantiene controlada mientras toma la medicación.

                    La causa es desconocida en el 95% de los casos pero aparece por la combinación compleja de factores genéticos, ambientales y de estilo de vida, por ello el primer tratamiento es mejorar estos factores (ver consejos).
                    TXT],
                ['¿A qué parte de mi cuerpo daña?', <<<'TXT'
                    Corazón: El corazón debe bombear con más fuerza, lo que engrosa sus paredes y puede provocar insuficiencia cardíaca. También lo irrita, pudiendo causar arritmias.

                    Cerebro: La presión elevada daña las arterias cerebrales y aumenta el riesgo de ictus.

                    Riñones: Deteriora los pequeños vasos que filtran la sangre, pudiendo causar insuficiencia renal.

                    Ojos: Daña los vasos de la retina y puede afectar a la visión (retinopatía hipertensiva).

                    Piernas: Si afecta a las arterias de las piernas causa dolor al caminar.

                    Impotencia sexual: En los hombres puede ser causa de impotencia.
                    TXT],
                ['Consejos', <<<'TXT'
                    Medir su tensión arterial periódicamente: Si continúa con la tensión alta (>140/90 mmHg) consulta al doctor, ya que a veces es necesario asociar varios fármacos para controlarla correctamente.

                    Dejar de fumar: El tabaco aumenta la presión arterial y la frecuencia cardiaca. Además, las personas hipertensas fumadoras multiplican el efecto perjudicial del tabaco. Dejar de fumar tiene unos efectos positivos superiores a cualquier medicación para la hipertensión.

                    Limitar el consumo de alcohol: El consumo excesivo de alcohol provoca el incremento de la presión arterial y otras alteraciones perjudiciales para el corazón y otros órganos.

                    Perder peso: El sobrepeso es una causa de hipertensión. Rebajarlo reduce la presión arterial y disminuye el riesgo cardiovascular y de diabetes.

                    Aumentar la actividad física: La realización de ejercicio físico regular consigue bajar las cifras de presión arterial. Además, aumenta la masa muscular y la capacidad de esfuerzo, ayuda a controlar el peso y logra disminuir el riesgo cardiovascular.

                    Comer una dieta saludable: Los hipertensos deben disminuir el consumo de sal y alimentos que la contengan. También es necesario consumir frutas, verduras, legumbres, frutos secos, pan y otros cereales. Por último, usar aceite de oliva como grasa principal e incrementar la ingesta de aves y pescado en detrimento de las carnes rojas.

                    Reducir el estrés.

                    Tomar la medicación antihipertensiva correctamente.

                    Fuente: Fundación Española del Corazón
                    TXT],
            ],
            'hipercolesterolemia' => [
                ['¿Qué es?', <<<'TXT'
                    El colesterol es una sustancia grasa natural y necesaria que circula por la sangre y que el cuerpo utiliza para formar células sanas y producir hormonas. Parte de él se produce en el hígado y otra parte se obtiene a través de los alimentos.

                    La hipercolesterolemia es la elevación de los niveles de colesterol total y/o de colesterol LDL (colesterol "malo") en sangre por encima de los valores recomendados (>200 mg/dl).

                    Al haber un exceso, este se deposita y acumula en las paredes de las arterias, un proceso conocido como arteriosclerosis (acumulación de placas de grasa que impiden el paso de sangre) que daña los órganos produciendo distintas afectaciones.

                    Fuente: Organización Mundial de la Salud (OMS) / Fundación Española del Corazón (FEC)
                    TXT],
                ['¿Qué es importante saber?', <<<'TXT'
                    Es totalmente silenciosa: La mayoría de las personas no presentan síntomas, por lo que puede pasar desapercibida durante años o puedes creer que no tiene importancia mientras daña las arterias de forma progresiva.

                    No solo depende de lo que comes: Aunque la dieta influye, hasta un porcentaje importante puede deberse a factores genéticos (como la hipercolesterolemia familiar), la edad o alteraciones metabólicas. Por ello, a veces los cambios en el estilo de vida no bastan y se requiere medicación.

                    La medicación controla, no cura: Si se han recetado fármacos, estos deben mantenerse de forma continuada según las indicaciones médicas; si se suspenden, los niveles de colesterol volverán a subir.
                    TXT],
                ['¿A qué parte de mi cuerpo daña?', <<<'TXT'
                    Corazón: El depósito de colesterol "malo" en las arterias coronarias reduce el riego sanguíneo, lo que puede provocar angina de pecho o un infarto agudo de miocardio.

                    Cerebro: Si la acumulación de placas de grasa afecta a las arterias que suministran sangre al cerebro, aumenta drásticamente el riesgo de sufrir un ictus (infarto cerebral).

                    Extremidades (Piernas): Puede estrechar las arterias periféricas que llevan sangre a las piernas, provocando dolor al caminar (claudicación intermitente) u otros problemas circulatorios.

                    Fuente: Fundación Española del Corazón (FEC) / Sociedad Española de Arteriosclerosis (SEA)
                    TXT],
                ['Consejos', <<<'TXT'
                    Realizar analíticas periódicas: Conocer los niveles de lípidos en sangre mediante análisis de sangre es la única forma de detectarlo a tiempo, especialmente si hay antecedentes familiares de enfermedad cardiovascular (ictus/infartos…).

                    Dejar de fumar: El tabaco reduce el colesterol "bueno" (HDL), daña las paredes de las arterias y multiplica el riesgo de trombosis y enfermedades cardiovasculares.

                    Limitar o evitar el consumo de alcohol: El alcohol en exceso altera el metabolismo de las grasas y eleva los triglicéridos y el riesgo hepático.

                    Perder peso en caso de sobrepeso: Reducir el exceso de grasa corporal ayuda de manera directa a disminuir el colesterol LDL y los triglicéridos.

                    Aumentar la actividad física: El ejercicio aeróbico regular (como caminar a buen ritmo, correr suave, nadar o ir en bicicleta de 3 a 5 días por semana) es altamente eficaz para elevar el colesterol HDL ("bueno") y reducir el LDL.

                    Seguir una dieta cardiosaludable (Dieta Mediterránea):
                    • Reducir drásticamente las grasas saturadas y evitar bollería, fritos comerciales y precocinados.
                    • Incrementar el consumo de fibra (frutas, verduras, hortalizas, legumbres y cereales integrales).
                    • Usar aceite de oliva virgen como grasa principal.
                    • Consumir pescado azul (sardinas, salmón, atún, caballa) al menos 2 o 3 veces por semana por su aporte de omega-3.

                    Tomar la medicación correctamente: Si el médico ha prescrito fármacos reductores del colesterol (estatinas, ezetimibe u otros), deben tomarse de forma estricta según la pauta establecida.

                    Fuente: Fundación Española del Corazón, semFYC
                    TXT],
            ],
        ];
    }

    /**
     * @return array<string, array{enfermedad: string, para_que_sirve: string, si_no_lo_tomo: string, como_se_administra: string, efectos_secundarios: string, otras_formas: string, dosis_olvidada: string}>
     */
    private function farmacos(): array
    {
        $proteccion = 'Un olvido aislado no altera de forma crítica su evolución, pero el cumplimiento riguroso de la pauta diaria es el factor determinante para garantizar la protección cardiovascular a largo plazo.';

        return [
            'Enalapril' => [
                'enfermedad' => 'hipertension',
                'para_que_sirve' => "El enalapril se utiliza para tratar la tensión arterial alta (hipertensión) y para tratar la insuficiencia cardíaca (debilitamiento de la función del corazón), funciona ensanchando sus vasos sanguíneos y esto disminuye su presión arterial.\n\nEste medicamento pertenece al grupo de medicamentos llamados inhibidores de la enzima de conversión de la angiotensina (IECA).",
                'si_no_lo_tomo' => 'Nunca se debe suspender por cuenta propia, ya que una retirada brusca puede provocar crisis hipertensivas o taquicardias de rebote. Puede no notar síntomas pero se producirán daños a largo plazo.',
                'como_se_administra' => "Vía oral. Puede tomarse con o sin alimentos.\n\nEl comprimido se puede partir en dosis iguales.",
                'efectos_secundarios' => 'Los más frecuentes son mareos, visión borrosa, tos, náuseas o cansancio.',
                'otras_formas' => 'Comprimidos o comprimidos bucodispersables (que son aquellos que se disuelven directamente en la boca con la propia saliva sin necesidad de tragarlos enteros con agua).',
                'dosis_olvidada' => "Si olvidó tomar un comprimido, no tome la dosis olvidada. Tome la dosis siguiente en su hora habitual.\n\n{$proteccion}",
            ],
            'Losartán' => [
                'enfermedad' => 'hipertension',
                'para_que_sirve' => "El Losartán es un medicamento para tratar la hipertensión. Ayuda a relajar los vasos sanguíneos para que baje la presión arterial y la sangre circule con más facilidad.\n\nTambién se utiliza para proteger los riñones, para tratar la insuficiencia cardiaca crónica cuando otros medicamentos no son adecuados y cuando hay un engrosamiento del ventrículo izquierdo del corazón para reducir el riesgo de sufrir un accidente cerebrovascular.\n\nPertenece a un grupo de medicamentos llamados ARA-II.",
                'si_no_lo_tomo' => 'Si no se toma según lo pautado, se pierde el control continuo de la presión y la protección para el corazón y los riñones que busca el tratamiento. Es importante no suspenderlo por cuenta propia, especialmente si se toma como único tratamiento.',
                'como_se_administra' => 'Los comprimidos deben tragarse enteros con un vaso de agua, con o sin alimentos, intentando tomar la dosis diaria aproximadamente a la misma hora cada día.',
                'efectos_secundarios' => 'Frecuentes (hasta 1 de cada 10 personas): mareos, presión arterial baja (incluida hipotensión ortostática al ponerse de pie), debilidad, fatiga, hipoglucemia (bajo azúcar en sangre), hiperpotasemia (potasio alto en sangre), cambios o insuficiencia en la función renal, anemia y aumento de urea, creatinina o potasio en sangre en insuficiencia cardiaca.',
                'otras_formas' => 'Comprimidos recubiertos con película EFG.',
                'dosis_olvidada' => "Si olvidó tomar un comprimido, no tome la dosis olvidada. Tome la dosis siguiente en su hora habitual y no tome una dosis doble para compensar la olvidada.\n\n{$proteccion}",
            ],
            'Amlodipino' => [
                'enfermedad' => 'hipertension',
                'para_que_sirve' => "El Amlodipino se utiliza para tratar la tensión arterial alta (hipertensión) o un cierto tipo de dolor en el pecho llamado angina. Funciona relajando los vasos sanguíneos, de modo que la sangre pasa a través de ellos más fácilmente.\n\nPertenece a un grupo de medicamentos conocidos como antagonistas del calcio.",
                'si_no_lo_tomo' => "Si deja de tomarlo, el medicamento dejará de hacer efecto sobre sus vasos sanguíneos. Esto provoca que las arterias vuelvan a contraerse y que su presión arterial aumente de nuevo. Puede no notar síntomas pero se producirán daños a largo plazo.\n\nAdemás, si toma el fármaco para la angina de pecho, es probable que reaparezcan los episodios de dolor. Por este motivo, cualquier modificación en la pauta debe ser supervisada siempre por su médico.",
                'como_se_administra' => "Puede tomar este medicamento vía oral antes o después de las comidas. Se lo debe tomar a la misma hora cada día, con un vaso de agua.\n\nNo debe consumir pomelo, ni zumo de pomelo ya que potencia su efecto y puede provocar una bajada excesiva de la tensión.",
                'efectos_secundarios' => 'Edema (retención de líquidos), dolor de cabeza, mareos, somnolencia (especialmente al principio del tratamiento), palpitaciones (sentir los latidos del corazón).',
                'otras_formas' => 'Comprimido.',
                'dosis_olvidada' => "Si olvidó tomar una dosis, no tome esa dosis. Tome la siguiente dosis a la hora correcta. No tome una dosis doble para compensar las dosis olvidadas.\n\n{$proteccion}",
            ],
            'Ezetimiba' => [
                'enfermedad' => 'hipercolesterolemia',
                'para_que_sirve' => "La Ezetimiba se usa para reducir la cantidad de colesterol LDL (\"colesterol malo\") en la sangre. En concreto, lo hace impidiendo la absorción de colesterol en el intestino (tanto el que procede de los alimentos como el que tu propio cuerpo produce).\n\nAclaración: Este fármaco no bloquea el 100% del colesterol que ingieres, solo una parte. Por ello es importante recordar que la medicación no es un \"pase libre\" para comer alimentos grasos. Una dieta equilibrada y baja en colesterol es esencial para que el fármaco produzca su efecto.",
                'si_no_lo_tomo' => 'Si deja de tomar la ezetimiba, sus niveles de colesterol aumentarán. Por consecuencia, la acumulación de colesterol y grasas en las paredes de las arterias (un proceso conocido como aterosclerosis) reducirá el paso de sangre al corazón, el cerebro y otras partes del cuerpo, aumentando el riesgo de enfermedades del corazón, anginas de pecho y accidentes cerebrovasculares (ictus o infartos).',
                'como_se_administra' => 'Se puede tomar vía oral con o sin alimentos, preferiblemente a la misma hora cada día.',
                'efectos_secundarios' => "Lo más frecuente es dolor abdominal, dolor de cabeza, diarrea, flatulencia (gases), sensación de cansancio y elevación en la analítica de las transaminasas (indicadores del hígado).\n\nAsí mismo, si tiene dolor o debilidad muscular debe contactar con su médico.",
                'otras_formas' => 'Comprimido.',
                'dosis_olvidada' => "Si olvidó tomar una dosis, espere a la siguiente toma. No tome una dosis doble para compensar las dosis olvidadas.\n\n{$proteccion}",
            ],
            'Rosuvastatina' => [
                'enfermedad' => 'hipercolesterolemia',
                'para_que_sirve' => "Es un tipo de medicamento para disminuir el colesterol \"malo\" (LDL). En concreto, lo hace disminuyendo la cantidad de colesterol que produce tu propio hígado.\n\nEste medicamento también puede reducir su nivel de triglicéridos, otro tipo de grasa en la sangre que puede aumentar el riesgo de enfermedad del corazón.",
                'si_no_lo_tomo' => 'Si deja de tomar su medicación, sus niveles de colesterol aumentarán. A largo plazo, la acumulación de colesterol y grasas en las paredes de las arterias (un proceso conocido como aterosclerosis) reducirá el paso de sangre al corazón, el cerebro y otras partes del cuerpo, aumentando el riesgo de enfermedades del corazón, anginas de pecho y accidentes cerebrovasculares (ictus o infartos).',
                'como_se_administra' => 'Los comprimidos deben tragarse enteros con un vaso de agua y pueden tomarse a cualquier hora del día con o sin comida.',
                'efectos_secundarios' => "Los posibles efectos más frecuentes son: dolor de cabeza, estómago o muscular, estreñimiento, náuseas, debilidad, mareos y el aumento en los niveles de azúcar en la sangre (si es usted diabético vigile sus niveles de azúcar en sangre).\n\nSi presenta una reacción alérgica, deje de tomar el medicamento y consulte a su médico.",
                'otras_formas' => 'Puedes encontrarlas en comprimidos recubiertos con película o sin recubrir.',
                'dosis_olvidada' => "Si olvidó tomar una dosis, tome la dosis olvidada tan pronto como se acuerde. Sin embargo, si es casi la hora de la siguiente dosis, sáltela y tome la siguiente dosis prevista a la hora correcta.\n\nNo tome una dosis doble para compensar las dosis olvidadas.\n\n{$proteccion}",
            ],
            'Atorvastatina' => [
                'enfermedad' => 'hipercolesterolemia',
                'para_que_sirve' => "Es un tipo de medicamento para disminuir el colesterol \"malo\" (LDL). En concreto, lo hace disminuyendo la cantidad de colesterol que produce tu propio hígado.\n\nEste medicamento también puede reducir su nivel de triglicéridos, otro tipo de grasa en la sangre que puede aumentar el riesgo de enfermedad del corazón.",
                'si_no_lo_tomo' => 'Si deja de tomar su medicación, sus niveles de colesterol aumentarán. A largo plazo, la acumulación de colesterol y grasas en las paredes de las arterias (un proceso conocido como aterosclerosis) reducirá el paso de sangre al corazón, el cerebro y otras partes del cuerpo, aumentando el riesgo de enfermedades del corazón, anginas de pecho y accidentes cerebrovasculares (ictus o infartos).',
                'como_se_administra' => 'Los comprimidos deben tragarse enteros con un vaso de agua y pueden tomarse a cualquier hora del día con o sin comida.',
                'efectos_secundarios' => "Los posibles efectos más frecuentes son: inflamación de las fosas nasales, dolor de garganta, sangrado por la nariz, aumento en los niveles de azúcar en la sangre (si es usted diabético vigile sus niveles de azúcar en sangre), dolor de cabeza, náuseas, estreñimiento/diarrea, gases, indigestión, dolor en las articulaciones o músculos.\n\nSi presenta una reacción alérgica, deje de tomar el medicamento y consulte a su médico.",
                'otras_formas' => 'Puedes encontrarlas en comprimidos recubiertos con película o sin recubrir y en comprimidos masticables.',
                'dosis_olvidada' => "Si olvidó tomar una dosis, tome la dosis olvidada tan pronto como se acuerde. Sin embargo, si es casi la hora de la siguiente dosis, sáltela y tome la siguiente dosis prevista a la hora correcta.\n\nNo tome una dosis doble para compensar las dosis olvidadas.\n\n{$proteccion}",
            ],
        ];
    }
}
