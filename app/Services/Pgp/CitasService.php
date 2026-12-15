<?php

namespace App\Services\Pgp;

use App\Services\Gci\GciConnection;

/**
 * Conteos de citas de Comfenalco en GCI (solo lectura). Ningún dato de pacientes sale de aquí.
 * SQL idéntica a dashboard-pgp/includes/datos_pgp.php.
 *
 * El CUPS de la cita es CIT_CITA.CITCUPSQX = GE_CODIGOS.CODID: se filtra por ID, no por código.
 */
class CitasService
{
    public function __construct(
        private readonly GciConnection $gci,
        private readonly Calendario $calendario,
        private readonly string $entidad,
        private readonly array $estados,
    ) {}

    /** FROM + WHERE común: citas de la entidad con los IDs de CUPS dados, en el mes. */
    public function fromCitasPgp(array $codids, string $mes): string
    {
        $r   = $this->calendario->rangoMes($mes);
        $ids = implode(',', array_map('intval', $codids));
        $ent = str_replace("'", "''", $this->entidad);

        return "
        FROM CIT_CITA C
        INNER JOIN GE_TERCEROS ENT ON ENT.TERID = C.CITENTIDAD
        LEFT JOIN CIT_JORNADAS_MA J ON J.ID = C.CITJORNADA
        WHERE C.CITFECHA >= '{$r['iniSql']}' AND C.CITFECHA < '{$r['finSql']}'
          AND ENT.TERNOMBRECOMERCIAL CONTAINING '$ent'
          AND C.CITCUPSQX IN ($ids)";
    }

    /**
     * Totales del mes: por estado, total, sin canceladas (válidas), atendidas, incumplidas
     * y pacientes distintos (sin canceladas).
     */
    public function resumenMes(array $codids, string $mes): array
    {
        $from  = $this->fromCitasPgp($codids, $mes);
        $est   = array_fill_keys(array_keys($this->estados), 0);
        $otros = 0;
        foreach ($this->gci->select("SELECT C.CITESTADO AS EST, COUNT(*) AS N $from GROUP BY C.CITESTADO") as $r) {
            $k = (int) trim((string) $r['EST']);
            if (isset($est[$k])) {
                $est[$k] += (int) $r['N'];
            } else {
                $otros += (int) $r['N'];
            }
        }
        $pac = $this->gci->select("SELECT COUNT(DISTINCT C.CITPACIENTE) AS P $from AND C.CITESTADO <> 1")[0] ?? [];

        $total = array_sum($est) + $otros;

        return [
            'estados'     => $est,
            'total'       => $total,
            'canceladas'  => $est[1],
            'sinCanc'     => $total - $est[1],
            'atendidas'   => $est[2],
            'incumplidas' => $est[3],
            'pacientes'   => (int) ($pac['P'] ?? 0),
        ];
    }

    /**
     * Ejecutado del mes por CUPS: [cups => cantidad]. Ejecutado = cita atendida (CITESTADO = 2).
     * EMG (930860) y neuroconducción (891509) se facturan por extremidad/nervio: su cantidad es
     * HISSESIONESCUPS.HISCANTIDAD de la sesión, por código (validado contra RIPS de oct. y facturación de nov. y dic. 2026).
     *
     * @param  string[]  $cupsLista
     */
    public function ejecutadasPorCups(array $cupsLista, string $mes): array
    {
        $porCodid = [];
        foreach ($cupsLista as $cups) {
            foreach (config("pgp.cups.$cups.codids") as $id) {
                $porCodid[$id] = (string) $cups;
            }
        }
        $out = array_fill_keys(array_map('strval', $cupsLista), 0);
        $from = $this->fromCitasPgp(array_keys($porCodid), $mes);
        foreach ($this->gci->select("SELECT C.CITCUPSQX AS CODID, COUNT(*) AS N $from AND C.CITESTADO = 2 GROUP BY C.CITCUPSQX") as $f) {
            if (isset($porCodid[(int) $f['CODID']])) {
                $out[$porCodid[(int) $f['CODID']]] += (int) $f['N'];
            }
        }

        $electro = array_values(array_intersect(['930860', '891509'], array_keys($out)));
        if ($electro) {
            $r   = $this->calendario->rangoMes($mes);
            $ids = implode(',', array_map('intval', array_merge(config('pgp.cups.930860.codids'), config('pgp.cups.891509.codids'))));
            $ent = str_replace("'", "''", $this->entidad);
            $unidades = [];
            // DISTINCT por (sesión, registro): varias citas comparten la misma sesión.
            foreach ($this->gci->select("SELECT DISTINCT HC.HISIDSESION AS S, HC.HISREGISTRO AS R, TRIM(K.CODCUPS) AS CUPS, HC.HISCANTIDAD AS CANT
                FROM CIT_CITA C
                INNER JOIN GE_TERCEROS ENT ON ENT.TERID = C.CITENTIDAD
                INNER JOIN HISSESIONESCITAS SC ON SC.HISCITID = C.CITID
                INNER JOIN HISSESIONESCUPS HC ON HC.HISIDSESION = SC.HISIDSESION
                INNER JOIN GE_CODIGOS K ON K.CODID = HC.HISCODIGO
                WHERE C.CITFECHA >= '{$r['iniSql']}' AND C.CITFECHA < '{$r['finSql']}'
                  AND ENT.TERNOMBRECOMERCIAL CONTAINING '$ent'
                  AND C.CITCUPSQX IN ($ids) AND C.CITESTADO = 2") as $f) {
                $unidades[$f['CUPS']] = ($unidades[$f['CUPS']] ?? 0) + (int) $f['CANT'];
            }
            foreach ($electro as $cups) {
                $out[$cups] = $unidades[$cups] ?? 0;
            }
        }

        return $out;
    }

    /** Citas por día y estado: ['2027-02-01' => [estado => n]]. */
    public function citasPorDia(array $codids, string $mes): array
    {
        $from = $this->fromCitasPgp($codids, $mes);
        $dias = [];
        foreach ($this->gci->select("SELECT C.CITFECHA AS F, C.CITESTADO AS EST, COUNT(*) AS N $from GROUP BY C.CITFECHA, C.CITESTADO") as $r) {
            $d = substr((string) $r['F'], 0, 10);
            $k = (int) trim((string) $r['EST']);
            $dias[$d][$k] = ($dias[$d][$k] ?? 0) + (int) $r['N'];
        }
        ksort($dias);

        return $dias;
    }

    /** Citas por jornada: ['JORNADA' => ['total' =>, 'canc' =>, 'aten' =>]], de mayor a menor. */
    public function citasPorJornada(array $codids, string $mes): array
    {
        $from = $this->fromCitasPgp($codids, $mes);
        $out  = [];
        foreach ($this->gci->select("SELECT J.DESCRIPCION AS JOR, C.CITESTADO AS EST, COUNT(*) AS N $from GROUP BY J.DESCRIPCION, C.CITESTADO") as $r) {
            $j = trim((string) $r['JOR']) ?: '(sin jornada)';
            $k = (int) trim((string) $r['EST']);
            $n = (int) $r['N'];
            $out[$j]['total'] = ($out[$j]['total'] ?? 0) + $n;
            $out[$j]['canc']  = ($out[$j]['canc'] ?? 0) + ($k === 1 ? $n : 0);
            $out[$j]['aten']  = ($out[$j]['aten'] ?? 0) + ($k === 2 ? $n : 0);
        }
        uasort($out, fn ($a, $b) => $b['total'] <=> $a['total']);

        return $out;
    }
}
