<?php

namespace App\Services\Pgp;

/**
 * Fórmulas del Resumen (portadas del inicio de dashboard-pgp/public/index.php).
 * Solo números: el formato y el HTML van en la vista.
 *
 *  - Válidas (sinCanc)  = total − canceladas → es lo que cuenta contra el cupo
 *  - Disponibles        = cupo − válidas − prioritarios
 *  - % ejecución        = ejecutadas (atendidas; EMG y NC en unidades) ÷ cupo
 *  - Inasistencia       = incumplidas ÷ (atendidas + incumplidas)
 *  - Cancelación        = canceladas ÷ total
 *  - Sesiones/paciente  = válidas ÷ pacientes distintos
 */
class Indicadores
{
    public const MAX_PUNTOS = 14;

    public static function dif(?float $a, ?float $b): ?float
    {
        return ($a === null || $b === null) ? null : $a - $b;
    }

    /**
     * @param  array  $act     resumenMes del mes
     * @param  array  $ant     resumenMes del mes anterior
     * @param  array  $porDia  citasPorDia del mes
     * @param  array  $cap     capacidadAgenda del mes
     * @param  string[]  $habiles  días hábiles del mes
     * @param  string  $hoy    'Y-m-d'
     */
    public static function resumen(int $cupo, ?int $prio, array $act, array $ant, array $porDia, array $cap, array $habiles, string $hoy): array
    {
        $nHab       = count($habiles);
        $cupoDiario = $nHab ? $cupo / $nHab : 0;

        // KPIs
        $ejec    = pct($act['ejecutadas'], $cupo);
        $ejecAnt = $ant['total'] ? pct($ant['ejecutadas'], $cupo) : null;
        $inas    = pct($act['incumplidas'], $act['atendidas'] + $act['incumplidas']);
        $inasAnt = pct($ant['incumplidas'], $ant['atendidas'] + $ant['incumplidas']);
        $canc    = pct($act['canceladas'], $act['total']);
        $cancAnt = pct($ant['canceladas'], $ant['total']);
        $ses     = $act['pacientes'] ? $act['sinCanc'] / $act['pacientes'] : null;
        $sesAnt  = $ant['pacientes'] ? $ant['sinCanc'] / $ant['pacientes'] : null;

        // Gráfica de puntos: un punto = $unidad citas válidas
        $valDia = [];
        foreach ($habiles as $d) {
            $e = $porDia[$d] ?? [];
            $valDia[$d] = array_sum($e) - ($e[1] ?? 0);
        }
        $fueraHabil = 0;
        foreach ($porDia as $d => $e) {
            if (! in_array($d, $habiles, true)) {
                $fueraHabil += array_sum($e) - ($e[1] ?? 0);
            }
        }
        $escala = max($valDia ? max($valDia) : 0, $cupoDiario * 1.25, 1);
        $unidad = max(1, (int) ceil($escala / self::MAX_PUNTOS));

        $columnas = [];
        foreach ($habiles as $d) {
            $v   = $valDia[$d];
            $pts = min(self::MAX_PUNTOS, (int) round($v / $unidad));
            if ($v > 0 && $pts === 0) {
                $pts = 1;
            }
            $r = $cupoDiario ? $v / $cupoDiario : 0;
            $columnas[] = [
                'fecha'    => $d,
                'etiqueta' => etiquetaDia($d),
                'valor'    => $v,
                'puntos'   => $pts,
                'color'    => $r > 1 ? 'bg-error' : ($r >= 0.9 ? 'bg-accent' : 'bg-warning'),
                'futuro'   => $d > $hoy,
            ];
        }
        $idxHoy = array_search($hoy, $habiles, true);
        $marcas = [];
        if ($nHab) {
            foreach (array_unique([0, (int) floor($nHab / 4), (int) floor($nHab / 2), (int) floor(3 * $nHab / 4), $nHab - 1]) as $i) {
                $marcas[] = ['etiqueta' => etiquetaDia($habiles[$i]), 'esHoy' => $habiles[$i] === $hoy];
            }
        }

        // Capacidad
        $ap = $cap['aperturados'];

        return [
            'cupo'        => $cupo,
            'cupoDiario'  => $cupoDiario,
            'diasHabiles' => $nHab,
            'prio'        => $prio,
            'disponibles' => $cupo - $act['sinCanc'] - ($prio ?? 0),

            'ejec' => $ejec, 'ejecAnt' => $ejecAnt, 'difEjec' => self::dif($ejec, $ejecAnt),
            'inas' => $inas, 'inasAnt' => $inasAnt, 'difInas' => self::dif($inas, $inasAnt),
            'canc' => $canc, 'cancAnt' => $cancAnt, 'difCanc' => self::dif($canc, $cancAnt),
            'ses'  => $ses,  'sesAnt'  => $sesAnt,  'difSes'  => self::dif($ses, $sesAnt),

            'grafica' => [
                'columnas'   => $columnas,
                'unidad'     => $unidad,
                'topePts'    => $cupoDiario / $unidad,
                'leftHoy'    => $idxHoy === false ? null : ($idxHoy + 0.5) * 100 / $nHab,
                'marcas'     => $marcas,
                'fueraHabil' => $fueraHabil,
            ],

            'ocupPct' => $ap ? ($cap['ocupados'] + $cap['bloqueados']) * 100 / $ap : 0,
            'wOcup'   => $ap ? $cap['ocupados'] * 100 / $ap : 0,
            'wBloq'   => $ap ? $cap['bloqueados'] * 100 / $ap : 0,
        ];
    }
}
