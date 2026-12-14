<?php

namespace App\Services\Pqrs;

use DateTimeImmutable;

/**
 * Indicadores de entrada y respuesta de PQRS, comunes a TRANKI y a la BD Contención.
 * Cada caso es un arreglo con 'fecha' (Y-m-d) y, si existe, 'dias' (días calendario hasta la respuesta).
 */
class IndicadoresPqrs
{
    /** Rangos de días de respuesta para la gráfica de distribución. */
    public const RANGOS = ['0 a 1 día' => [0, 1], '2 a 3 días' => [2, 3], '4 a 7 días' => [4, 7], '8 a 15 días' => [8, 15], 'Más de 15 días' => [16, PHP_INT_MAX]];

    /**
     * @param  list<array>  $casos  ya filtrados al periodo
     * @return array{total:int, dias:int, porDia:float, porSemana:float, serie:list<array>, agrupado:string}
     */
    public static function entradas(array $casos, DateTimeImmutable $desde, DateTimeImmutable $hasta): array
    {
        $dias = max(1, (int) $desde->diff($hasta)->days + 1);
        $total = count($casos);
        $porFecha = array_count_values(array_column($casos, 'fecha'));

        // Hasta 45 días: barras por día; más: por semana (lunes a domingo).
        $semanal = $dias > 45;
        $serie = [];
        for ($d = $desde; $d <= $hasta; $d = $d->modify('+1 day')) {
            $clave = $semanal ? $d->modify('monday this week')->format('Y-m-d') : $d->format('Y-m-d');
            $serie[$clave] ??= ['inicio' => $clave, 'valor' => 0];
            $serie[$clave]['valor'] += $porFecha[$d->format('Y-m-d')] ?? 0;
        }

        return [
            'total' => $total,
            'dias' => $dias,
            'porDia' => $total / $dias,
            'porSemana' => $total * 7 / $dias,
            'serie' => array_values($serie),
            'agrupado' => $semanal ? 'semana' : 'dia',
        ];
    }

    /** @return array{respondidas:int, pendientes:int, promedio:?float, mediana:?float, rangos:array<string,int>} */
    public static function respuesta(array $casos): array
    {
        $dias = array_values(array_filter(array_column($casos, 'dias'), fn ($d) => $d !== null));
        sort($dias);
        $n = count($dias);
        $rangos = array_map(fn () => 0, self::RANGOS);
        foreach ($dias as $d) {
            foreach (self::RANGOS as $nombre => [$min, $max]) {
                if ($d >= $min && $d <= $max) {
                    $rangos[$nombre]++;
                    break;
                }
            }
        }

        return [
            'respondidas' => $n,
            'pendientes' => count($casos) - $n,
            'promedio' => $n ? array_sum($dias) / $n : null,
            'mediana' => $n ? ($n % 2 ? $dias[intdiv($n, 2)] : ($dias[$n / 2 - 1] + $dias[$n / 2]) / 2) : null,
            'rangos' => $rangos,
        ];
    }

    /** Conteo por un campo, mayor primero; lo que pase de $max se junta en «Otros». */
    public static function porCampo(array $casos, string $campo, int $max = 8): array
    {
        $conteo = array_count_values(array_map(fn ($c) => (string) ($c[$campo] ?? ''), $casos));
        arsort($conteo);
        if (count($conteo) > $max) {
            $resto = array_sum(array_slice($conteo, $max - 1));
            $conteo = array_slice($conteo, 0, $max - 1, true) + ['Otros' => $resto];
        }

        return $conteo;
    }
}
