<?php

namespace App\Services\Pgp;

use DateTime;

/**
 * Fechas del mes: rango para SQL, mes anterior y días hábiles (lunes a viernes sin festivos).
 */
class Calendario
{
    /** @param  string[]  $festivos  Fechas 'Y-m-d' */
    public function __construct(private readonly array $festivos) {}

    /** @return string[] */
    public function festivos(): array
    {
        return $this->festivos;
    }

    /** Inicio y fin (exclusivo) del mes, como DateTime y como texto para SQL. */
    public function rangoMes(string $mes): array
    {
        $ini = new DateTime("$mes-01");
        $fin = (clone $ini)->modify('first day of next month');

        return [
            'ini'    => $ini,
            'fin'    => $fin,
            'iniSql' => $ini->format('Y-m-d') . ' 00:00:00',
            'finSql' => $fin->format('Y-m-d') . ' 00:00:00',
        ];
    }

    public function mesAnterior(string $mes): string
    {
        return (new DateTime("$mes-01"))->modify('-1 month')->format('Y-m');
    }

    /** @return string[] Fechas 'Y-m-d' de lunes a viernes, sin festivos. */
    public function diasHabiles(string $mes): array
    {
        $r = $this->rangoMes($mes);
        $dias = [];
        for ($d = clone $r['ini']; $d < $r['fin']; $d->modify('+1 day')) {
            $f = $d->format('Y-m-d');
            if ((int) $d->format('N') <= 5 && ! in_array($f, $this->festivos, true)) {
                $dias[] = $f;
            }
        }

        return $dias;
    }

    public function esFestivo(string $fecha): bool
    {
        return in_array($fecha, $this->festivos, true);
    }
}
