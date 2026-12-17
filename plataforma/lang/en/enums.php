<?php

return [
    'rol' => [
        'superadmin' => 'Super administrator',
        'medico' => 'Healthcare professional',
        'admin_centro' => 'Centre administrator',
    ],
    'profesion' => [
        'medicina' => 'Doctor',
        'enfermeria' => 'Nurse',
        'farmacia' => 'Pharmacist',
    ],
    'dimension_oms' => [
        'paciente' => 'Patient-related',
        'tratamiento' => 'Therapy-related',
        'enfermedad' => 'Condition-related',
        'sistema' => 'Health system-related',
        'socioeconomica' => 'Socioeconomic',
    ],
    'estado_barrera_detectada' => ['pendiente' => 'Pending', 'confirmada' => 'Confirmed', 'descartada' => 'Dismissed'],
    'tipo_alerta' => [
        'critica' => 'Low adherence',
        'sin_registro' => 'No records',
        'inventario' => 'Medication run out',
        'cambios_registro' => 'Changes at sign-up',
        'urgencia' => 'Emergency detected by the assistant',
    ],
    'forma_farmaceutica' => [
        'comprimido' => 'Tablet',
        'bucodispersable' => 'Orodispersible tablet',
        'capsula' => 'Capsule',
        'solucion_oral' => 'Oral solution',
        'gotas' => 'Drops',
        'sobre' => 'Sachet',
        'inhalador' => 'Inhaler',
        'inyectable' => 'Injection',
        'parche' => 'Patch',
        'topica' => 'Cream or ointment',
        'otra' => 'Other',
    ],
    'nivel' => [
        'buena' => 'Optimal',
        'mejorable' => 'Moderate',
        'critica' => 'Low',
        'sin_datos' => 'No data',
    ],
];
