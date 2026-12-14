<?php

/**
 * Conexión de solo lectura a GCI (Firebird, dialecto 1).
 * Las credenciales viven en .env; nunca escribirlas aquí.
 */
return [
    'host'     => env('GCI_HOST'),
    'port'     => env('GCI_PORT', '3050'),
    'database' => env('GCI_DATABASE'),
    'username' => env('GCI_USER'),
    'password' => env('GCI_PASSWORD'),
    'charset'  => env('GCI_CHARSET', 'UTF8'),
];
