<?php

return [
    'rol' => [
        'superadmin' => 'Superadministrador',
        'medico' => 'Profesional sanitario',
        'admin_centro' => 'Administrador de centro',
    ],
    'dimension_oms' => [
        'paciente' => 'Relacionadas con el paciente',
        'tratamiento' => 'Relacionadas con el tratamiento',
        'enfermedad' => 'Relacionadas con la enfermedad',
        'sistema' => 'Relacionadas con el sistema sanitario',
        'socioeconomica' => 'Socioeconómicas',
    ],
    'tipo_alerta' => [
        'critica' => 'Adherencia baja',
        'sin_registro' => 'Sin registros',
        'inventario' => 'Medicación agotada',
        'cambios_registro' => 'Cambios al registrarse',
    ],
    'nivel' => [
        'buena' => 'Óptima',
        'mejorable' => 'Moderada',
        'critica' => 'Baja',
        'sin_datos' => 'Sin datos',
    ],
];
