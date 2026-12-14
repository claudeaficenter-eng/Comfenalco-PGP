<?php

namespace App\Support;

/**
 * Íconos Lucide (lucide-static 0.460.0, licencia ISC) guardados en resources/icons.
 * Se insertan como SVG en línea para que tomen el color del texto (currentColor).
 * Para agregar uno: copiar su .svg desde lucide.dev/icons a resources/icons.
 */
class Icono
{
    /** @var array<string, string> */
    private static array $cache = [];

    public static function svg(string $nombre, string $clase = 'w-5 h-5'): string
    {
        if (! isset(self::$cache[$nombre])) {
            $ruta = resource_path('icons/' . basename($nombre) . '.svg');
            $svg  = is_file($ruta) ? (string) file_get_contents($ruta) : '';
            $svg  = preg_replace('/<!--.*?-->\s*/s', '', $svg);
            // Quita class/width/height solo de la etiqueta <svg> (los <rect> internos los necesitan)
            $svg  = preg_replace_callback('/<svg\b[^>]*>/', fn ($m) => preg_replace('/\s(class|width|height)="[^"]*"/', '', $m[0]), $svg, 1);
            self::$cache[$nombre] = trim(preg_replace('/\s+/', ' ', $svg));
        }
        if (self::$cache[$nombre] === '') {
            return '';
        }

        return preg_replace('/^<svg/', '<svg class="' . e($clase) . ' shrink-0" aria-hidden="true" focusable="false"', self::$cache[$nombre]);
    }
}
