<?php

namespace App\Console\Commands;

use App\Services\Gci\GciConnection;
use App\Services\Pgp\Calendario;
use Illuminate\Console\Command;
use Throwable;

/**
 * Explorador de GCI (solo lectura, solo conteos y nombres de columnas). Reemplaza a dashboard-pgp/public/esquema.php.
 *
 *   php artisan gci:esquema                       → jornadas y CUPS del mes actual
 *   php artisan gci:esquema --mes=2026-11
 *   php artisan gci:esquema --tabla=CIT_CITA      → columnas de una tabla
 */
class GciEsquema extends Command
{
    protected $signature = 'gci:esquema {--mes= : Mes AAAA-MM (por defecto el actual)} {--tabla=* : Mostrar las columnas de estas tablas}';

    protected $description = 'Explora GCI: jornadas, CUPS usados en las citas y columnas de tablas (solo lectura)';

    public function handle(GciConnection $gci, Calendario $cal): int
    {
        $tablas = array_map('strtoupper', (array) $this->option('tabla'));
        if ($tablas) {
            foreach ($tablas as $t) {
                if (! preg_match('/^[A-Z0-9_$]+$/', $t)) {
                    $this->error("Nombre de tabla inválido: $t");

                    return self::FAILURE;
                }
                $this->seccion($gci, "Columnas de $t", "SELECT TRIM(RF.RDB\$FIELD_NAME) AS COLUMNA, RF.RDB\$FIELD_POSITION AS POS
                    FROM RDB\$RELATION_FIELDS RF WHERE RF.RDB\$RELATION_NAME = '$t' ORDER BY RF.RDB\$FIELD_POSITION");
            }

            return self::SUCCESS;
        }

        $mes = (string) ($this->option('mes') ?: date('Y-m'));
        $r = $cal->rangoMes($mes);
        $rango = "C.CITFECHA >= '{$r['iniSql']}' AND C.CITFECHA < '{$r['finSql']}'";

        $this->seccion($gci, "Jornadas activas: citas no canceladas de $mes y cuántas tienen CUPS (CITCUPSQX)", "
            SELECT J.ID, J.DESCRIPCION, COUNT(C.CITID) AS CITAS, COUNT(C.CITCUPSQX) AS CON_CUPS
            FROM CIT_JORNADAS_MA J
            LEFT JOIN CIT_CITA C ON C.CITJORNADA = J.ID AND $rango AND C.CITESTADO <> 1
            WHERE J.INACTIVO = 0 OR J.INACTIVO IS NULL
            GROUP BY J.ID, J.DESCRIPCION
            ORDER BY 3 DESC");

        $this->seccion($gci, "CUPS registrados en las citas de $mes (top 60)", "
            SELECT J.DESCRIPCION AS JORNADA, C.CITCUPSQX AS CODID, COUNT(*) AS CITAS
            FROM CIT_CITA C JOIN CIT_JORNADAS_MA J ON J.ID = C.CITJORNADA
            WHERE $rango AND C.CITESTADO <> 1 AND C.CITCUPSQX IS NOT NULL
            GROUP BY J.DESCRIPCION, C.CITCUPSQX
            ORDER BY 3 DESC ROWS 60");

        return self::SUCCESS;
    }

    private function seccion(GciConnection $gci, string $titulo, string $sql): void
    {
        $this->newLine();
        $this->line("<options=bold>$titulo</>");
        try {
            $filas = array_map(fn ($f) => array_map(fn ($v) => trim((string) $v), $f), $gci->select($sql));
            $filas ? $this->table(array_keys($filas[0]), $filas) : $this->line('<comment>Sin resultados</comment>');
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
    }
}
