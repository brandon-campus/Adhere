<?php

return [
    'rol' => [
        'superadmin' => 'Superadministrador',
        'medico' => 'Profesional sanitario',
        'admin_centro' => 'Administrador de centro',
    ],
    'profesion' => [
        'medicina' => 'Doctor/a',
        'enfermeria' => 'Enfermero/a',
        'farmacia' => 'Farmacéutico/a',
    ],
    'dimension_oms' => [
        'paciente' => 'Relacionadas con el paciente',
        'tratamiento' => 'Relacionadas con el tratamiento',
        'enfermedad' => 'Relacionadas con la enfermedad',
        'sistema' => 'Relacionadas con el sistema sanitario',
        'socioeconomica' => 'Socioeconómicas',
    ],
    'estado_barrera_detectada' => ['pendiente' => 'Pendiente', 'confirmada' => 'Confirmada', 'descartada' => 'Descartada'],
    'tipo_alerta' => [
        'critica' => 'Adherencia baja',
        'sin_registro' => 'Sin registros',
        'inventario' => 'Medicación agotada',
        'cambios_registro' => 'Cambios al registrarse',
        'urgencia' => 'Urgencia detectada por el asistente',
    ],
    'forma_farmaceutica' => [
        'comprimido' => 'Comprimido',
        'bucodispersable' => 'Comprimido bucodispersable',
        'capsula' => 'Cápsula',
        'solucion_oral' => 'Solución oral',
        'gotas' => 'Gotas',
        'sobre' => 'Sobre',
        'inhalador' => 'Inhalador',
        'inyectable' => 'Inyectable',
        'parche' => 'Parche',
        'topica' => 'Crema o pomada',
        'otra' => 'Otra',
    ],
    'nivel' => [
        'buena' => 'Óptima',
        'mejorable' => 'Moderada',
        'critica' => 'Baja',
        'sin_datos' => 'Sin datos',
    ],
];
