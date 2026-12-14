<?php

return [
    'mes_piloto' => '2027-02',
    'mes_referencia' => '2026-08',

    'grupos' => [
        'fono' => ['nombre' => 'Fonoaudiología', 'cups' => ['937001', '937401']],
        'ocupacional' => ['nombre' => 'Terapia ocupacional', 'cups' => ['938301', '938303']],
        'electrodiagnostico' => ['nombre' => 'Electrodiagnóstico', 'cups' => ['930860', '891509']],
        'fisiatria' => ['nombre' => 'Fisiatría', 'cups' => ['890264', '890364']],
    ],

    'servicios' => [
        'T FISICA' => '931001',
        'T FISICA NEURO' => '931101',
        'T FISICA VAL' => '890211',
        'T FISICA NEURO VAL' => '890211',
        'HIDROTERAPIA' => '933301',
        'PISO PELVICO' => '933701',
        'T LENGUAJE' => '937001',
        'T LENGUAJE NEURO' => '937401',
        'T LENGUAJE VAL' => '890210',
        'T OCUPACIONAL' => '938303',
        'T OCUPACIONAL NEURO' => '938301',
        'T OCUPACIONAL VAL' => '890213',
        'ELECTROMIOGRAFIA' => 'electrodiagnostico',
        'FISIATRIA' => 'fisiatria',
    ],

    // Respaldo de las jornadas documentadas, sin el prefijo CAP/ARL.
    'jornadas' => [
        '931001' => ['FISIOTERAPIA NORTE', 'FISIOTERAPIA SUR'],
        '931101' => ['FISIOTERAPIA NEURO SUR', 'T F INDIVIDUAL SUR', 'T F ESCOLAR SUR', 'T F PARVULO', 'TF ESCOLAR NORTE'],
        '933301' => ['HIDROTERAPIA NORTE', 'HIDROTERAPIA SUR'],
        '933701' => ['PISO PELVICO'],
        '890211' => ['VALORACIONES T F NORTE', 'VALORACIONES TF SUR', 'VALORACIONES TF NEURO SUR'],
        '890213' => ['VALORACIONES T O SUR'],
        '890210' => ['VALORACIONES T L SUR'],
        'electrodiagnostico' => ['ELECTROMIOGRAFIA'],
        'fisiatria' => ['FISIATRIA', 'FISIATRIA NORTE'],
    ],
    'prefijos_jornada' => [
        'fono' => ['T L ', 'TL ', 'TERAPIA DE LENGUAJE '],
        'ocupacional' => ['T O ', 'TO ', 'TERAPIA OCUPACIONAL '],
    ],
];
