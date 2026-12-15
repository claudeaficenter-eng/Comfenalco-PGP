<?php

/**
 * Parámetros del PGP Comfenalco Valle EPS (portado de dashboard-pgp/config/cupos.php).
 *
 * - codids: IDs de GE_CODIGOS que guarda CIT_CITA.CITCUPSQX para ese CUPS.
 *   Se filtra por ID (no por texto) porque 4 códigos cambian de dígito entre GCI y Comfenalco.
 * - cupo: CANT. ESP. de la nota técnica de agosto 2026 (se asume igual para los demás meses).
 * - valor: VALOR UNIT. (columna C) de la misma nota técnica. Costo ejecutado = ejecutadas × valor.
 *
 * Ojo: PHP convierte las claves '931001' en enteros. Al comparar con el CUPS del request usar (string).
 */
return [

    'entidad' => 'COMFENALCO VALLE EPS',

    'cups_defecto' => '931001',

    'cups' => [
        '931001' => ['nombre' => 'Terapia física integral',          'codids' => [408],      'cupo' => 7062, 'valor' => 14933],
        '890211' => ['nombre' => 'Valoración terapia física',         'codids' => [810],      'cupo' => 968, 'valor' => 14924],
        '933301' => ['nombre' => 'Hidroterapia',                      'codids' => [3],        'cupo' => 701, 'valor' => 44261],
        '938301' => ['nombre' => 'Neuro terapia ocupacional',         'codids' => [816, 594], 'cupo' => 660, 'valor' => 23610],  // 594 pendiente de confirmar
        '937401' => ['nombre' => 'Neuro fonoaudiología',              'codids' => [813],      'cupo' => 615, 'valor' => 23610],
        '938303' => ['nombre' => 'Terapia ocupacional integral',      'codids' => [821],      'cupo' => 546, 'valor' => 14939],
        '931101' => ['nombre' => 'Neuro terapia física',              'codids' => [815],      'cupo' => 515, 'valor' => 23610],
        '933701' => ['nombre' => 'Piso pélvico',                      'codids' => [632],      'cupo' => 480, 'valor' => 14933],
        '937001' => ['nombre' => 'Fonoaudiología integral',           'codids' => [814],      'cupo' => 405, 'valor' => 14937],
        '930860' => ['nombre' => 'Electromiografía',                  'codids' => [818],      'cupo' => 250, 'valor' => 60795],
        '891509' => ['nombre' => 'Neuroconducción',                   'codids' => [819],      'cupo' => 125, 'valor' => 44976],
        '890264' => ['nombre' => 'Fisiatría primera vez',             'codids' => [824],      'cupo' => 120, 'valor' => 61385],
        '890213' => ['nombre' => 'Valoración terapia ocupacional',    'codids' => [820],      'cupo' => 94, 'valor' => 14926],
        '890210' => ['nombre' => 'Valoración fonoaudiología',         'codids' => [812],      'cupo' => 89, 'valor' => 14923],
        '890364' => ['nombre' => 'Fisiatría control',                 'codids' => [825],      'cupo' => 57, 'valor' => 61385],
    ],

    /*
     * Reserva de prioritarios (tutelas, etc.) por mes y CUPS.
     * Pendiente: vendrá del Excel de quejas de TRANQUI. Sin dato, la tarjeta sale "Pendiente" y no se descuenta.
     * Ejemplo: '2027-02' => ['931001' => 0],
     */
    'prioritarios' => [],

    // Estados de CIT_CITA.CITESTADO
    'estados' => [
        0 => 'Asignada',
        1 => 'Cancelada',
        2 => 'Atendida',
        3 => 'Incumplida',
        4 => 'Reprogramada',
        5 => 'Queja',
    ],

    // Festivos de Colombia (Ley Emiliani). Ampliar cuando se trabajen otros meses.
    'festivos' => [
        '2026-11-02', '2026-11-16',
        '2026-12-08', '2026-12-25',
        '2027-01-01', '2027-01-11',
        '2027-03-22', '2027-03-25', '2027-03-26',
    ],

    // Caché de resultados de GCI
    'cache_minutos'      => (int) env('PGP_CACHE_MINUTOS', 5),
    'cache_max_archivos' => (int) env('PGP_CACHE_MAX_ARCHIVOS', 40),
];
