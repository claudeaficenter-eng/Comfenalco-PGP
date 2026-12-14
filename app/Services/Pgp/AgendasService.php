<?php

namespace App\Services\Pgp;

use App\Services\Gci\GciConnection;
use Carbon\CarbonImmutable;

class AgendasService
{
    public function __construct(
        private readonly GciConnection $gci,
        private readonly Calendario $calendario,
        private readonly ClasificadorAgenda $clasificador,
    ) {}

    public function consultar(string $mes): array
    {
        $rango = $this->calendario->rangoMes($mes);
        $entre = fn (string $campo) => "$campo >= '{$rango['iniSql']}' AND $campo < '{$rango['finSql']}'";
        $jornadas = "J.ID <> 85 AND UPPER(TRIM(J.DESCRIPCION)) STARTING WITH 'CAP'";
        $entidad = str_replace("'", "''", config('pgp.entidad'));

        $abiertos = $this->gci->select("SELECT A.IDJORNADA AS J, A.IDESPECIALISTA AS E,
                    B.FECHACONSULTA AS F, B.HORA AS H, J.DESCRIPCION AS JORNADA, ESP.TERNOMBRECOMPLETO AS ESPECIALISTA
            FROM CIT_HORARIOS A
            JOIN CIT_HORARIOSDET B ON B.REGISTRO = A.REGISTRO
            JOIN CIT_JORNADAS_MA J ON J.ID = A.IDJORNADA
            LEFT JOIN GE_TERCEROS ESP ON ESP.TERID = A.IDESPECIALISTA
            WHERE {$entre('B.FECHACONSULTA')} AND $jornadas");

        $bloqueados = $this->llaves($this->gci->select("SELECT H.IDJORNADA AS J, H.IDESPECIALISTA AS E, H.FECHA AS F, H.HORA AS H
            FROM CIT_BLOQUEOHORA H JOIN CIT_JORNADAS_MA J ON J.ID = H.IDJORNADA
            WHERE {$entre('H.FECHA')} AND $jornadas"));
        $ocupados = [];
        foreach ($this->gci->select("SELECT DISTINCT C.CITJORNADA AS J, C.CITESPECIALISTA AS E, C.CITFECHA AS F, C.CITHORA AS H,
                   CASE WHEN ENT.TERNOMBRECOMERCIAL CONTAINING '$entidad' THEN 1 ELSE 0 END AS ES_COMFENALCO
            FROM CIT_CITA C JOIN CIT_JORNADAS_MA J ON J.ID = C.CITJORNADA
            LEFT JOIN GE_TERCEROS ENT ON ENT.TERID = C.CITENTIDAD
            WHERE {$entre('C.CITFECHA')} AND $jornadas AND C.CITESTADO <> 1") as $fila) {
            $llave = CapacidadService::llave($fila['J'], $fila['E'], $fila['F'], $fila['H']);
            // Una cita confirmada de Comfenalco cuenta una vez aunque haya otro registro en el mismo espacio.
            $ocupados[$llave] = (int) $fila['ES_COMFENALCO'] === 1 || ($ocupados[$llave] ?? false);
        }

        $cupsPorId = [];
        foreach (config('pgp.cups') as $cups => $datos) {
            foreach ($datos['codids'] as $id) {
                $cupsPorId[$id] = $cups;
            }
        }
        $ids = implode(',', array_map('intval', array_keys($cupsPorId)));
        $horaAsignada = 'CASE WHEN C.CITESTADO = 0 THEN C.CITHORA ELSE NULL END';
        $citas = $this->gci->select("SELECT C.CITJORNADA AS J, C.CITESPECIALISTA AS E, C.CITFECHA AS F,
                    $horaAsignada AS H, J.DESCRIPCION AS JORNADA, ESP.TERNOMBRECOMPLETO AS ESPECIALISTA,
                    C.CITCUPSQX AS CODID, C.CITESTADO AS ESTADO, COUNT(*) AS N
            FROM CIT_CITA C
            JOIN GE_TERCEROS ENT ON ENT.TERID = C.CITENTIDAD
            LEFT JOIN CIT_JORNADAS_MA J ON J.ID = C.CITJORNADA
            LEFT JOIN GE_TERCEROS ESP ON ESP.TERID = C.CITESPECIALISTA
            WHERE {$entre('C.CITFECHA')} AND C.CITCUPSQX IN ($ids)
                AND ENT.TERNOMBRECOMERCIAL CONTAINING '$entidad'
            GROUP BY C.CITJORNADA, C.CITESPECIALISTA, C.CITFECHA, $horaAsignada, J.DESCRIPCION,
                     ESP.TERNOMBRECOMPLETO, C.CITCUPSQX, C.CITESTADO");

        $convenciones = $this->clasificador->cargar();
        $clasificaciones = $capacidad = $estados = $sinClasificar = $contados = [];
        foreach ($abiertos as $fila) {
            $llave = CapacidadService::llave($fila['J'], $fila['E'], $fila['F'], $fila['H']);
            if (isset($contados[$llave])) {
                continue;
            }
            $contados[$llave] = true;
            $jornada = trim((string) $fila['JORNADA']);
            $especialista = trim((string) $fila['ESPECIALISTA']);
            $par = $fila['J'].'|'.$fila['E'];
            $clasificacion = $clasificaciones[$par] ??= $this->clasificador->clasificar($jornada, $especialista, $convenciones ?? []);
            $servicio = $clasificacion['servicio'];
            if ($servicio === 'fuera') {
                continue;
            }
            if ($servicio === null) {
                $sinClasificar[$par] ??= ['jornada' => $jornada, 'especialista' => $especialista, 'abiertos' => 0];
                $sinClasificar[$par]['abiertos']++;

                continue;
            }

            $detalle = $this->detalle($fila, $clasificacion['sede']);
            $clave = $this->claveDetalle($detalle);
            $capacidad[$servicio][$clave] ??= $detalle;
            $capacidad[$servicio][$clave]['abiertos']++;
            $estado = match (true) {
                isset($bloqueados[$llave]) => 'bloqueados',
                ($ocupados[$llave] ?? false) => 'ocupados',
                isset($ocupados[$llave]) => 'ocupadosOtras',
                default => 'libres',
            };
            $capacidad[$servicio][$clave][$estado]++;
        }

        foreach ($citas as $fila) {
            $cups = $cupsPorId[$fila['CODID']];
            $par = $fila['J'].'|'.$fila['E'];
            $clasificacion = $clasificaciones[$par] ??= $this->clasificador->clasificar(
                (string) $fila['JORNADA'], (string) $fila['ESPECIALISTA'], $convenciones ?? [],
            );
            $detalle = $this->detalle($fila, $clasificacion['sede']);
            $clave = $this->claveDetalle($detalle);
            $estados[$cups][$clave] ??= $detalle;
            $estado = $fila['ESTADO'] === null ? 'otros' : (int) $fila['ESTADO'];
            $cantidad = (int) $fila['N'];
            $estados[$cups][$clave]['estados'][$estado] = ($estados[$cups][$clave]['estados'][$estado] ?? 0) + $cantidad;
            if ($estado === 0 && preg_match('/\b(\d{1,2}):(\d{2})/', (string) $fila['H'], $hora)) {
                $hhmm = sprintf('%02d:%s', (int) $hora[1], $hora[2]);
                $estados[$cups][$clave]['horasAsignadas'][$hhmm] = ($estados[$cups][$clave]['horasAsignadas'][$hhmm] ?? 0) + $cantidad;
            }
        }

        return [
            'capacidad' => $capacidad, 'citas' => $estados,
            'sinClasificar' => array_values($sinClasificar), 'usaConvenciones' => $convenciones !== null,
        ];
    }

    public function paraServicio(array $mes, string $cups, CarbonImmutable $ahora): array
    {
        $codigos = [$cups];
        $compartido = null;
        $detalle = [];
        foreach (config('agendas.grupos') as $grupo => $datos) {
            if (in_array($cups, $datos['cups'], true) && isset($mes['capacidad'][$grupo])) {
                $compartido = $datos['nombre'];
                $codigos = $datos['cups'];
                $detalle = $mes['capacidad'][$grupo];
                break;
            }
        }

        $cupoBase = 0;
        foreach ($codigos as $codigo) {
            $cupoBase += config("pgp.cups.$codigo.cupo");
            foreach ($mes['capacidad'][$codigo] ?? [] as $clave => $fila) {
                if (! isset($detalle[$clave])) {
                    $detalle[$clave] = $fila;
                    continue;
                }
                foreach (['abiertos', 'bloqueados', 'ocupados', 'ocupadosOtras', 'libres'] as $campo) {
                    $detalle[$clave][$campo] += $fila[$campo];
                }
            }
            foreach ($mes['citas'][$codigo] ?? [] as $clave => $fila) {
                if (! isset($detalle[$clave])) {
                    $detalle[$clave] = $fila;
                    continue;
                }
                foreach ($fila['estados'] as $estado => $cantidad) {
                    $detalle[$clave]['estados'][$estado] = ($detalle[$clave]['estados'][$estado] ?? 0) + $cantidad;
                }
                foreach ($fila['horasAsignadas'] as $hora => $cantidad) {
                    $detalle[$clave]['horasAsignadas'][$hora] = ($detalle[$clave]['horasAsignadas'][$hora] ?? 0) + $cantidad;
                }
            }
        }

        $hoy = $ahora->format('Y-m-d');
        $horaActual = $ahora->format('H:i');
        $totales = array_fill_keys(['abiertos', 'bloqueados', 'ocupados', 'ocupadosOtras', 'libres'], 0);
        ksort($detalle);
        foreach ($detalle as &$fila) {
            foreach ($totales as $campo => $total) {
                $totales[$campo] = $total + $fila[$campo];
            }
            $fila['asignadasPasadas'] = match (true) {
                $fila['fecha'] < $hoy => $fila['estados'][0] ?? 0,
                $fila['fecha'] === $hoy => array_sum(array_filter($fila['horasAsignadas'], fn ($hora) => $hora < $horaActual, ARRAY_FILTER_USE_KEY)),
                default => 0,
            };
        }
        unset($fila);

        return [
            'compartido' => $compartido, 'codigos' => $codigos, 'cupoBase' => $cupoBase,
            'detalle' => array_values($detalle), 'totales' => $totales,
        ];
    }

    private function llaves(array $filas): array
    {
        $llaves = [];
        foreach ($filas as $fila) {
            $llaves[CapacidadService::llave($fila['J'], $fila['E'], $fila['F'], $fila['H'])] = true;
        }

        return $llaves;
    }

    private function detalle(array $fila, string $sede): array
    {
        $jornada = trim((string) $fila['JORNADA']);

        return [
            'fecha' => substr($fila['F'], 0, 10), 'sede' => $sede, 'idJornada' => $fila['J'],
            'jornada' => $jornada ?: 'Sin jornada', 'arl' => str_starts_with(strtoupper($jornada), 'ARL'),
            'abiertos' => 0, 'bloqueados' => 0, 'ocupados' => 0, 'ocupadosOtras' => 0, 'libres' => 0,
            'estados' => [], 'horasAsignadas' => [],
        ];
    }

    private function claveDetalle(array $detalle): string
    {
        return $detalle['fecha'].'|'.$detalle['sede'].'|'.$detalle['idJornada'];
    }
}
