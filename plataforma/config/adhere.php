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
        // Semáforo de adherencia (PRD §5.9). Pedido de la clienta (27/11): Óptima ≥ 80 %, Moderada 70–79 %, Baja < 70 %.
        'umbral_buena' => 80,
        'umbral_mejorable' => 70,
        'periodo_adherencia_dias' => 30,
        'puntos_tendencia' => 5,
        'dias_fase_iniciacion' => 90,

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
        // Texto que ve el paciente ante una señal de alarma. Vacío = texto por defecto traducido.
        'mensaje_alarma' => null,
    ],

    /*
    | Días hacia adelante para los que se generan las tomas programadas.
    */
    'horizonte_tomas_dias' => 7,

    /*
    | Asistente IA: detrás de un flag para poder desactivarlo sin tocar código (PRD §5.4).
    */
    'asistente_habilitado' => (bool) env('ASSISTANT_ENABLED', false),

    /*
    | Asistente: proveedor de respuestas y límites de la conversación.
    | Driver "mock": respuestas simuladas a partir de la ficha del fármaco (prototipo, sin LLM).
    | Driver "webhook": envía la pregunta por POST al workflow de n8n y espera su respuesta.
    */
    'asistente' => [
        'driver' => env('ASSISTANT_DRIVER', 'mock'),
        'webhook_url' => env('N8N_ASISTENTE_WEBHOOK_URL'),
        'webhook_segundos_espera' => (int) env('ASSISTANT_WEBHOOK_TIMEOUT', 60),
        'mensajes_historial' => 30,
        'max_caracteres' => 500,

        // [A CONFIRMAR con la clienta] Si una alarma detectada por el asistente crea una alerta para el médico.
        'alerta_urgencia' => (bool) env('ASISTENTE_ALERTA_URGENCIA', false),

        // [A CONFIRMAR con la clienta] Sugerencia al médico: misma subbarrera N o más veces en D días.
        'sugerencia_min_veces' => (int) env('ASISTENTE_SUGERENCIA_MIN_VECES', 2),
        'sugerencia_dias' => (int) env('ASISTENTE_SUGERENCIA_DIAS', 30),

        // Periodos del informe del asistente en la ficha clínica (días) y el de por defecto.
        'periodos_informe' => [7, 30, 90],
        'periodo_informe' => 30,
    ],

    // Autoría que se muestra en la app del paciente ("adhere by …").
    'autora' => env('ADHERE_AUTORA', 'Paula García Martínez'),

    'idiomas' => ['es', 'ca', 'en'],

    /*
    | Unidades de dosis disponibles al configurar un medicamento.
    */
    'unidades' => ['comprimido', 'capsula', 'ml', 'gota', 'sobre'],

    /*
    | Una toma del día se puede registrar a cualquier hora (la hora programada es para la alarma).
    | Si la diferencia con la hora programada supera estos minutos (antes o después), se pide confirmación.
    */
    'minutos_aviso_hora_habitual' => 120,

    /*
    | Cookie que vincula el navegador del paciente con su cuenta (token del dispositivo).
    */
    'cookie_dispositivo' => 'adhere_dispositivo',
    'dias_cookie_dispositivo' => 400,

];
