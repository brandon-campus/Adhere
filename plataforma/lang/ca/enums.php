<?php

// Esborrany pendent de revisió per Adhere.
return [
    'rol' => [
        'superadmin' => 'Superadministrador',
        'medico' => 'Professional sanitari',
        'admin_centro' => 'Administrador de centre',
    ],
    'profesion' => [
        'medicina' => 'Doctor/a',
        'enfermeria' => 'Infermer/a',
        'farmacia' => 'Farmacèutic/a',
    ],
    'dimension_oms' => [
        'paciente' => 'Relacionades amb el pacient',
        'tratamiento' => 'Relacionades amb el tractament',
        'enfermedad' => 'Relacionades amb la malaltia',
        'sistema' => 'Relacionades amb el sistema sanitari',
        'socioeconomica' => 'Socioeconòmiques',
    ],
    'estado_barrera_detectada' => ['pendiente' => 'Pendent', 'confirmada' => 'Confirmada', 'descartada' => 'Descartada'],
    'tipo_alerta' => [
        'critica' => 'Adherència baixa',
        'sin_registro' => 'Sense registres',
        'inventario' => 'Medicació esgotada',
        'cambios_registro' => 'Canvis en registrar-se',
        'urgencia' => 'Urgència detectada per l’assistent',
    ],
    'forma_farmaceutica' => [
        'comprimido' => 'Comprimit',
        'bucodispersable' => 'Comprimit bucodispersable',
        'capsula' => 'Càpsula',
        'solucion_oral' => 'Solució oral',
        'gotas' => 'Gotes',
        'sobre' => 'Sobre',
        'inhalador' => 'Inhalador',
        'inyectable' => 'Injectable',
        'parche' => 'Pegat',
        'topica' => 'Crema o pomada',
        'otra' => 'Altra',
    ],
    'nivel' => [
        'buena' => 'Òptima',
        'mejorable' => 'Moderada',
        'critica' => 'Baixa',
        'sin_datos' => 'Sense dades',
    ],
];
