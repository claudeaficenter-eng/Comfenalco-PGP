<?php

namespace App\Console\Commands;

use App\Services\Pgp\CapacidadService;
use App\Services\Pgp\CitasService;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

/**
 * Validación de paridad de la migración: corre las funciones del dashboard viejo (PHP plano)
 * y los servicios nuevos contra GCI, y exige resultados idénticos.
 *
 * El código viejo corre en un proceso PHP aparte porque define funciones globales
 * con los mismos nombres que app/helpers.php (n0, p1, pct...).
 */
class CompararPgp extends Command
{
    protected $signature = 'pgp:comparar
        {--viejo=C:\laragon\www\dashboard-pgp : Carpeta del dashboard en PHP plano}
        {--cups=931001,890211,937401 : CUPS a comparar, separados por coma}
        {--meses=2026-08,2026-11,2026-12 : Meses a comparar, separados por coma}';

    protected $description = 'Compara los resultados del dashboard viejo (PHP plano) con los servicios de Laravel';

    public function handle(CitasService $citas, CapacidadService $capacidad): int
    {
        $viejo = rtrim((string) $this->option('viejo'), '\\/');
        if (! is_file("$viejo/includes/datos_pgp.php")) {
            $this->error("No se encontró $viejo/includes/datos_pgp.php");

            return self::FAILURE;
        }

        $diferencias = 0;
        $filas = [];
        foreach (explode(',', (string) $this->option('cups')) as $cups) {
            $cups = trim($cups);
            $ids  = config("pgp.cups.$cups.codids");
            if (! $ids) {
                $this->warn("CUPS $cups no está en config/pgp.php; se omite.");
                continue;
            }
            foreach (explode(',', (string) $this->option('meses')) as $mes) {
                $mes = trim($mes);
                $antes = $this->viejo($viejo, $ids, $mes);
                $ahora = [
                    'resumen'   => $citas->resumenMes($ids, $mes),
                    'dias'      => $citas->citasPorDia($ids, $mes),
                    'jornadas'  => $citas->citasPorJornada($ids, $mes),
                    'capacidad' => $capacidad->capacidadAgenda($ids, $mes),
                ];
                foreach ($ahora as $parte => $valor) {
                    // JSON normaliza tipos y claves igual en ambos lados
                    $igual = json_encode($valor) === json_encode($antes[$parte] ?? null);
                    $diferencias += $igual ? 0 : 1;
                    $filas[] = [$cups, $mes, $parte, $this->resumir($parte, $valor), $igual ? '<info>IGUAL</info>' : '<error>DIFERENTE</error>'];
                }
            }
        }

        $this->table(['CUPS', 'Mes', 'Parte', 'Valor nuevo', 'Resultado'], $filas);
        if ($diferencias) {
            $this->error("$diferencias diferencias encontradas.");

            return self::FAILURE;
        }
        $this->info('Paridad completa: el dashboard en Laravel da los mismos resultados que el anterior.');

        return self::SUCCESS;
    }

    /** Ejecuta las funciones del dashboard viejo en otro proceso y devuelve sus resultados. */
    private function viejo(string $dir, array $ids, string $mes): array
    {
        $codigo = sprintf(
            'chdir(%s); require "includes/datos_pgp.php"; $db = conexionGCI(); $ids = %s; $mes = %s;'
            . 'echo json_encode(["resumen" => resumenMes($db, $ids, $mes), "dias" => citasPorDia($db, $ids, $mes),'
            . '"jornadas" => citasPorJornada($db, $ids, $mes), "capacidad" => capacidadAgenda($db, $ids, $mes)]);',
            var_export($dir, true), var_export($ids, true), var_export($mes, true)
        );
        $p = new Process([PHP_BINARY, '-r', $codigo]);
        $p->setTimeout(300);
        $p->mustRun();

        return json_decode($p->getOutput(), true) ?? [];
    }

    private function resumir(string $parte, array $v): string
    {
        return match ($parte) {
            'resumen'   => "total {$v['total']} · válidas {$v['sinCanc']} · canc {$v['canceladas']}",
            'dias'      => count($v) . ' días',
            'jornadas'  => count($v) . ' jornadas',
            'capacidad' => "aper {$v['aperturados']} · bloq {$v['bloqueados']} · asig {$v['ocupados']}",
            default     => '',
        };
    }
}
