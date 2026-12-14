<?php

/**
 * Funciones de formato usadas en las vistas (portadas de dashboard-pgp/includes/datos_pgp.php).
 * Se cargan con composer.json → autoload.files.
 */

if (! function_exists('n0')) {
    /** Número entero con separador de miles colombiano: 7.062 */
    function n0($n): string
    {
        return number_format((float) $n, 0, ',', '.');
    }
}

if (! function_exists('p1')) {
    /** Porcentaje con un decimal: 49,7% */
    function p1($n): string
    {
        return number_format((float) $n, 1, ',', '.') . '%';
    }
}

if (! function_exists('pct')) {
    /** a ÷ b × 100, o null si b es 0. */
    function pct($a, $b): ?float
    {
        return $b ? $a * 100 / $b : null;
    }
}

if (! function_exists('variacion')) {
    /** Variación porcentual vs mes anterior (null si no hay base). */
    function variacion($actual, $anterior): ?float
    {
        return $anterior ? ($actual - $anterior) * 100 / $anterior : null;
    }
}

if (! function_exists('nombreMes')) {
    /** '2026-08' → 'Agosto 2026' */
    function nombreMes(string $mes): string
    {
        static $m = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        $d = new DateTime("$mes-01");

        return $m[(int) $d->format('n')] . ' ' . $d->format('Y');
    }
}

if (! function_exists('etiquetaDia')) {
    /** '2026-08-03' → '03 Ago' */
    function etiquetaDia(string $fecha): string
    {
        static $m = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        $t = new DateTime($fecha);

        return $t->format('d') . ' ' . $m[(int) $t->format('n')];
    }
}
