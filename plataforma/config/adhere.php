<?php

/*
|--------------------------------------------------------------------------
| Adhere: valores por defecto
|--------------------------------------------------------------------------
|
| El superadministrador puede sobrescribir cualquiera de las claves de
| "ajustes" desde la administración (tabla `configuraciones`). Leer siempre
| a través de App\Services\Ajustes. Los marcados [A CONFIRMAR] están
| anotados en DECISIONES.md.
|
*/

return [

    'ajustes' => [
        // Semáforo de adherencia (PRD §5.9) [A CONFIRMAR]
        'umbral_buena' => 90,
        'umbral_mejorable' => 80,
        'periodo_adherencia_dias' => 30,
        'puntos_tendencia' => 5,

        // Registro de tomas
        'ventana_duplicados_minutos' => 30,
        'horas_hasta_sin_registro' => 3,

        // Alertas [A CONFIRMAR]
        'dias_sin_registro_alerta' => 3,
        'dias_aviso_inventario' => 5,

        // Privacidad
        'retencion_meses' => 5,
        'telefono_habilitado' => false,

        // Ayuda y soporte
        'email_soporte' => 'soporte@adhere.example',
        'video_tutorial_url' => null,

        // Asistente: señales de alarma que derivan a urgencias sin pasar por el LLM
        'palabras_alarma' => [
            'dolor en el pecho', 'dolor de pecho', 'no puedo respirar', 'dificultad para respirar',
            'me ahogo', 'desmayo', 'me he desmayado', 'pérdida de conocimiento', 'perdida de conocimiento',
        ],
    ],

    /*
    | Días hacia adelante para los que se generan las tomas programadas.
    */
    'horizonte_tomas_dias' => 7,

    /*
    | Asistente IA: detrás de un flag para poder desactivarlo sin tocar código (PRD §5.4).
    */
    'asistente_habilitado' => (bool) env('ASSISTANT_ENABLED', false),

    'idiomas' => ['es', 'ca', 'en'],

];
