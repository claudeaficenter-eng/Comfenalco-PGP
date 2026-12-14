<?php

return [
    // Enlace compartido del Excel en OneDrive (acceso con el vínculo). `php artisan contencion:descargar` lo baja a 'ruta'.
    'url' => env('BD_CONTENCION_URL'),
    // Ruta local del Excel (.xlsx) que lee el dashboard (o de una copia .csv).
    'ruta' => env('BD_CONTENCION_RUTA'),
    // Hoja del libro que tiene los casos (se ignoran espacios y mayúsculas). Si no existe, se usa la primera.
    'hoja' => env('BD_CONTENCION_HOJA', 'BD AFICENTER'),
];
