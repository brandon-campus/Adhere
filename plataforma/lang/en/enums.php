<?php

return [
    'rol' => [
        'superadmin' => 'Super administrator',
        'medico' => 'Healthcare professional',
        'admin_centro' => 'Centre administrator',
    ],
    'dimension_oms' => [
        'paciente' => 'Patient-related',
        'tratamiento' => 'Therapy-related',
        'enfermedad' => 'Condition-related',
        'sistema' => 'Health system-related',
        'socioeconomica' => 'Socioeconomic',
    ],
    'tipo_alerta' => [
        'critica' => 'Low adherence',
        'sin_registro' => 'No records',
        'inventario' => 'Medication run out',
        'cambios_registro' => 'Changes at sign-up',
    ],
    'nivel' => [
        'buena' => 'Optimal',
        'mejorable' => 'Moderate',
        'critica' => 'Low',
        'sin_datos' => 'No data',
    ],
];
