<?php

namespace App\Http\Controllers;

use App\Services\Gci\GciCache;
use App\Services\Pgp\Calendario;
use App\Services\Pgp\CitasService;
use App\Services\Pgp\Filtros;
use Illuminate\Http\Request;
use Throwable;

/** Distribución diaria: citas por día y estado contra el cupo diario, y desglose por jornada. */
class DistribucionController extends Controller
{
    public function __invoke(Request $request, CitasService $citas, Calendario $cal, GciCache $cache)
    {
        $f = Filtros::desdeRequest($request);

        try {
            $ids        = $f->codids;
            $porDia     = $cache->recordar("dias|{$f->cups}|{$f->mes}", fn () => $citas->citasPorDia($ids, $f->mes));
            $porJornada = $cache->recordar("jornadas|{$f->cups}|{$f->mes}", fn () => $citas->citasPorJornada($ids, $f->mes));
        } catch (Throwable $e) {
            return view('distribucion', ['f' => $f, 'error' => $e->getMessage()]);
        }

        return view('distribucion', ['f' => $f, 'error' => null] + self::tabla($porDia, $cal, $f) + ['porJornada' => $porJornada]);
    }

    /** Filas por día (hábiles + días con citas) y totales del mes. */
    public static function tabla(array $porDia, Calendario $cal, Filtros $f): array
    {
        $estados    = config('pgp.estados');
        $habiles    = $cal->diasHabiles($f->mes);
        $cupoDiario = count($habiles) ? $f->cupo / count($habiles) : 0;
        $diasSemana = ['', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];

        $todos = array_unique(array_merge($habiles, array_keys($porDia)));
        sort($todos);
        $tot  = array_fill_keys(array_keys($estados), 0);
        $filas = [];
        foreach ($todos as $d) {
            $e = $porDia[$d] ?? [];
            foreach ($e as $k => $n) {
                if (isset($tot[$k])) {
                    $tot[$k] += $n;
                }
            }
            $t  = array_sum($e);
            $sc = $t - ($e[1] ?? 0);
            $esHabil = in_array($d, $habiles, true);
            $dt = new \DateTime($d);
            $filas[] = [
                'fecha'   => $d,
                'dm'      => $dt->format('d/m'),
                'dia'     => $diasSemana[(int) $dt->format('N')] . ($cal->esFestivo($d) ? ' · festivo' : ''),
                'esHabil' => $esHabil,
                'estados' => $e,
                'total'   => $t,
                'sc'      => $sc,
                'dif'     => $esHabil ? $sc - $cupoDiario : null,
            ];
        }
        $tt = array_sum($tot);

        return [
            'filas'       => $filas,
            'tot'         => $tot,
            'totalMes'    => $tt,
            'validasMes'  => $tt - $tot[1],
            'cupoDiario'  => $cupoDiario,
            'diasHabiles' => count($habiles),
            'estados'     => $estados,
        ];
    }
}
