<?php

namespace Tests;

use App\Services\Gci\GciConnection;
use RuntimeException;

/**
 * GCI falso para pruebas: responde según la consulta, sin conectarse a Firebird.
 * Cada regla es [fragmento de SQL => filas]. Gana la primera regla cuyo fragmento aparezca en la consulta.
 */
class FakeGci extends GciConnection
{
    /** @var string[] Consultas recibidas, para verificar qué se pidió. */
    public array $consultas = [];

    /** @param  array<string, array|\Throwable>  $reglas */
    public function __construct(private array $reglas)
    {
        parent::__construct([]);
    }

    public function select(string $sql): array
    {
        $this->consultas[] = $sql;
        foreach ($this->reglas as $fragmento => $filas) {
            if (str_contains($sql, $fragmento)) {
                if ($filas instanceof \Throwable) {
                    throw $filas;
                }

                return $filas;
            }
        }

        throw new RuntimeException('FakeGci: consulta sin regla: ' . trim(preg_replace('/\s+/', ' ', $sql)));
    }

    /** Respuestas que imitan agosto 2026, CUPS 931001 (números reales del mes). */
    public static function agosto2026(): self
    {
        return new self([
            // resumenMes
            'SELECT C.CITESTADO AS EST' => [
                ['EST' => '0', 'N' => 768], ['EST' => '1', 'N' => 3844], ['EST' => '2', 'N' => 2633],
                ['EST' => '3', 'N' => 8],   ['EST' => '4', 'N' => 104],
            ],
            'COUNT(DISTINCT C.CITPACIENTE)' => [['P' => 1200]],
            // citasPorDia (un día hábil y un sábado)
            'SELECT C.CITFECHA AS F' => [
                ['F' => '2026-08-03 00:00:00', 'EST' => '0', 'N' => 300],
                ['F' => '2026-08-03 00:00:00', 'EST' => '1', 'N' => 50],
                ['F' => '2026-08-08 00:00:00', 'EST' => '2', 'N' => 12],
            ],
            // citasPorJornada
            'J.DESCRIPCION AS JOR' => [
                ['JOR' => 'CAP FISIOTERAPIA SUR ', 'EST' => '0', 'N' => 100],
                ['JOR' => 'CAP FISIOTERAPIA SUR ', 'EST' => '1', 'N' => 10],
                ['JOR' => 'ARL FISIOTERAPIA - SUR', 'EST' => '2', 'N' => 40],
            ],
            // capacidadAgenda: jornada 78 con 3 espacios: 08:00 bloqueado (y con cita), 08:20 con cita, 08:40 libre
            'DISTINCT C.CITJORNADA' => [['J' => 78]],
            'FROM CIT_BLOQUEOHORA H' => [['J' => 78, 'E' => 5, 'F' => '2026-08-03 00:00:00', 'H' => '08:00']],
            'FROM CIT_CITA E' => [
                ['J' => 78, 'E' => 5, 'F' => '2026-08-03 00:00:00', 'H' => '08:00'],
                ['J' => 78, 'E' => 5, 'F' => '2026-08-03 00:00:00', 'H' => '08:20 '],
            ],
            'CIT_HORARIOSDET' => [
                ['J' => 78, 'E' => 5, 'F' => '2026-08-03 00:00:00', 'H' => '08:00'],
                ['J' => 78, 'E' => 5, 'F' => '2026-08-03 00:00:00', 'H' => '08:20'],
                ['J' => 78, 'E' => 5, 'F' => '2026-08-03 00:00:00', 'H' => '08:40'],
            ],
            // conexión
            // ejecutadasPorCups: atendidas por código; EMG (818) y NC (819) se reemplazan por unidades
            'SELECT C.CITCUPSQX AS CODID' => [['CODID' => 408, 'N' => 2633], ['CODID' => 818, 'N' => 2]],
            'HISSESIONESCUPS' => [
                ['S' => 10, 'R' => 1, 'CUPS' => '930860', 'CANT' => 8], ['S' => 10, 'R' => 2, 'CUPS' => '891509', 'CANT' => 4],
                ['S' => 11, 'R' => 1, 'CUPS' => '930860', 'CANT' => 3],
            ],
            'RDB$DATABASE' => [['AHORA' => '2026-12-03 10:00:00']],
            'MON$DATABASE' => [['DIALECTO' => 1]],
            'CITFECHACREA' => [['TOTAL' => 5]],
        ]);
    }
}
