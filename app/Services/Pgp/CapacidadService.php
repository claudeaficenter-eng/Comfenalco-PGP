<?php

namespace App\Services\Pgp;

use App\Services\Gci\GciConnection;

/**
 * Capacidad de agenda del mes en las jornadas donde se agenda un CUPS (todas las entidades).
 * Un espacio = una fila de CIT_HORARIOSDET.
 *
 * Se traen espacios, bloqueos y citas en 3 consultas simples y se cruzan en PHP.
 * (Con subconsultas EXISTS por cada espacio tardaba ~35 s; así ~0,25 s con resultados idénticos.)
 * Solo se leen llaves (jornada, especialista, fecha, hora), ningún dato de pacientes.
 */
class CapacidadService
{
    public function __construct(
        private readonly GciConnection $gci,
        private readonly Calendario $calendario,
    ) {}

    /** Llave de un espacio de agenda. */
    public static function llave($jornada, $especialista, $fecha, $hora): string
    {
        return (int) $jornada . '|' . (int) $especialista . '|' . substr((string) $fecha, 0, 10) . '|' . trim((string) $hora);
    }

    /**
     * @return array{jornadas:int, aperturados:int, bloqueados:int, ocupados:int, disponibles:int}
     */
    public function capacidadAgenda(array $codids, string $mes): array
    {
        $r   = $this->calendario->rangoMes($mes);
        $ids = implode(',', array_map('intval', $codids));

        // Jornadas que usan este CUPS (el mes consultado; si aún no hay citas, el anterior)
        $sqlJor = function (string $m) use ($ids) {
            $rm = $this->calendario->rangoMes($m);

            return "SELECT DISTINCT C.CITJORNADA AS J FROM CIT_CITA C
                     WHERE C.CITFECHA >= '{$rm['iniSql']}' AND C.CITFECHA < '{$rm['finSql']}'
                       AND C.CITCUPSQX IN ($ids)";
        };
        $jornadas = array_map(fn ($x) => (int) $x['J'], $this->gci->select($sqlJor($mes)));
        if (! $jornadas) {
            $jornadas = array_map(fn ($x) => (int) $x['J'], $this->gci->select($sqlJor($this->calendario->mesAnterior($mes))));
        }
        $jornadas = array_values(array_filter($jornadas));
        if (! $jornadas) {
            return ['jornadas' => 0, 'aperturados' => 0, 'bloqueados' => 0, 'ocupados' => 0, 'disponibles' => 0];
        }
        $jIn   = implode(',', $jornadas);
        $rango = fn ($col) => "$col >= '{$r['iniSql']}' AND $col < '{$r['finSql']}'";

        $bloqueos = [];
        foreach ($this->gci->select("SELECT H.IDJORNADA AS J, H.IDESPECIALISTA AS E, H.FECHA AS F, H.HORA AS H
                     FROM CIT_BLOQUEOHORA H WHERE {$rango('H.FECHA')} AND H.IDJORNADA IN ($jIn)") as $x) {
            $bloqueos[self::llave($x['J'], $x['E'], $x['F'], $x['H'])] = true;
        }
        $citas = [];
        foreach ($this->gci->select("SELECT E.CITJORNADA AS J, E.CITESPECIALISTA AS E, E.CITFECHA AS F, E.CITHORA AS H
                     FROM CIT_CITA E WHERE {$rango('E.CITFECHA')} AND E.CITJORNADA IN ($jIn) AND E.CITESTADO <> 1") as $x) {
            $citas[self::llave($x['J'], $x['E'], $x['F'], $x['H'])] = true;
        }

        $apert = $bloq = $ocup = 0;
        foreach ($this->gci->select("SELECT A.IDJORNADA AS J, A.IDESPECIALISTA AS E, B.FECHACONSULTA AS F, B.HORA AS H
                     FROM CIT_HORARIOS A INNER JOIN CIT_HORARIOSDET B ON B.REGISTRO = A.REGISTRO
                     WHERE {$rango('B.FECHACONSULTA')} AND A.IDJORNADA IN ($jIn)") as $x) {
            $k = self::llave($x['J'], $x['E'], $x['F'], $x['H']);
            $apert++;
            if (isset($bloqueos[$k])) {
                $bloq++;            // bloqueado (aunque tenga cita)
            } elseif (isset($citas[$k])) {
                $ocup++;            // con cita no cancelada
            }
        }

        return [
            'jornadas'    => count($jornadas),
            'aperturados' => $apert,
            'bloqueados'  => $bloq,
            'ocupados'    => $ocup,
            'disponibles' => max(0, $apert - $bloq - $ocup),
        ];
    }
}
