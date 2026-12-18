<?php

namespace Database\Seeders;

use App\Enums\TipoDocumentoLegal;
use App\Models\AvisoLegal;
use Illuminate\Database\Seeder;

/**
 * Textos legales de la clienta (diciembre 2026), literales y publicados por pedido suyo.
 * Los puntos que no coinciden con lo que hace la app están en DECISIONES.md.
 * Se puede ejecutar varias veces: no pisa ni vuelve a publicar una versión que ya existe.
 */
class TextosLegalesSeeder extends Seeder
{
    public const VERSION = '2026-12';

    public function run(): void
    {
        foreach ([[TipoDocumentoLegal::AvisoLegal, $this->avisoLegal()], [TipoDocumentoLegal::Privacidad, $this->privacidad()]] as [$tipo, $texto]) {
            AvisoLegal::query()->firstOrCreate(
                ['tipo' => $tipo, 'version' => self::VERSION],
                ['contenido' => ['es' => $texto], 'publicado_at' => now()],
            );
        }
    }

    private function avisoLegal(): string
    {
        return <<<'TEXTO'
        Adhere es una herramienta digital de apoyo, educación y acompañamiento para el seguimiento de la adherencia terapéutica, utilizada en el marco del estudio Adhere-AP en colaboración entre la Universitat Rovira i Virgili (URV), el Institut Català de la Salut (ICS) y el Proyecto Adhere, con aprobación del CEIm IDIAP Jordi Gol.

        El asistente conversacional de la aplicación utiliza inteligencia artificial con fines exclusivamente informativos y de apoyo. Adhere no presta asistencia sanitaria, no diagnostica, no prescribe ni modifica tratamientos y no sustituye la consulta médica ni las indicaciones de tu equipo sanitario. Ante cualquier duda clínica, síntoma o efecto adverso, consulta con tu profesional sanitario.
        TEXTO;
    }

    private function privacidad(): string
    {
        return <<<'TEXTO'
        ### 1. Responsable del tratamiento y colaboración

        El tratamiento de datos del estudio Adhere-AP (aprobado por el CEIm IDIAP Jordi Gol) se realiza en el marco de la colaboración entre la Universitat Rovira i Virgili (URV), el Institut Català de la Salut (ICS) y el Proyecto Adhere (sujeto a la definición institucional definitiva de corresponsabilidad/encargo; contacto de privacidad: adhere.appsalud@gmail.com).

        El equipo investigador está formado por una alumna de la URV y sus dos tutores de Medicina Familiar y Comunitaria.

        ### 2. Finalidad del tratamiento

        Gestionar tu participación en el estudio Adhere-AP, facilitar el seguimiento de la adherencia terapéutica mediante registros y recordatorios, para evaluar la usabilidad, utilidad y funcionamiento de la herramienta conforme al protocolo del estudio.

        ### 3. Datos que se tratan y medidas de protección

        **Identificador del estudio y uso:** código alfanumérico de participante (ID), preferencias de la aplicación e idioma.

        **Datos de salud:** enfermedades o condiciones vinculadas al estudio, medicación, horarios, registros de tomas y motivos indicados ante tomas no realizadas o retrasadas. Aunque el equipo investigador conoce la identidad de los participantes del estudio conforme al protocolo, los datos de seguimiento se pseudonimizan mediante un código alfanumérico (ID), de modo que los registros no van asociados directamente a tu nombre en la plataforma, y el listado de correspondencia se custodia por separado bajo estricta seguridad por parte de la Investigadora Principal.

        ### 4. Base jurídica

        Tu consentimiento explícito (artículos 6.1.a y 9.2.a del RGPD y LOPDGDD 3/2018), otorgado en el marco de tu participación informada en el estudio Adhere-AP (con la Hoja de Información al Participante disponible para su descarga y el consentimiento del estudio gestionado previamente según el protocolo). Puedes retirar tu consentimiento en cualquier momento sin que ello afecte a tu atención sanitaria habitual ni a la validez del tratamiento previo a la retirada.

        ### 5. Quién accede a los datos y dónde se guardan

        Acceden únicamente el equipo investigador autorizado del estudio Adhere-AP y el equipo de sistemas del Institut Català de la Salut (ICS) encargado de la supervisión técnica y de seguridad.

        La información digital se almacena en un espacio protegido del servidor de la Gerencia Territorial del Camp de Tarragona (ICS), dentro de la Unión Europea, con acceso autenticado restrictivo y sin transferencias internacionales de datos fuera de la Unión Europea.

        ### 6. Plazo de conservación

        Los datos del estudio se conservarán durante su desarrollo y durante el periodo de custodia establecido en el protocolo (hasta 5 años), tras el cual serán eliminados de forma segura o anonimizados de forma irreversible para fines de investigación y análisis estadístico sin identificación personal.

        ### 7. Tus derechos

        Puedes solicitar el acceso, rectificación, supresión, limitación u oposición al tratamiento, así como la portabilidad cuando proceda, escribiendo a adhere.appsalud@gmail.com, indicando "Estudio Adhere-AP" y tu ID de participante.

        También tienes derecho a presentar una reclamación ante la Agencia Española de Protección de Datos (AEPD).
        TEXTO;
    }
}
