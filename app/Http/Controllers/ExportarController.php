<?php

namespace App\Http\Controllers;

use App\Services\Gci\GciCache;
use App\Services\Pgp\Calendario;
use App\Services\Pgp\CitasService;
use App\Services\Pgp\Filtros;
use Illuminate\Http\Request;
use Throwable;

/** Exporta a CSV (Excel en español: separador ;, con BOM) los conteos diarios del mes, por CUPS o globales. */
class ExportarController extends Controller
{
    public function __invoke(Request $request, CitasService $citas, Calendario $cal, GciCache $cache)
    {
        $f = Filtros::desdeRequest($request, permitirGlobal: true);
        $habiles    = $cal->diasHabiles($f->mes);
        $cupoDiario = count($habiles) ? $f->cupo / count($habiles) : 0;
        $estados    = config('pgp.estados');

        try {
            $ids    = $f->codids;
            $porDia = $cache->recordar("dias|{$f->cups}|{$f->mes}", fn () => $citas->citasPorDia($ids, $f->mes));
        } catch (Throwable $e) {
            return response('Error consultando GCI: ' . $e->getMessage(), 500)->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        return response()->streamDownload(function () use ($porDia, $habiles, $cupoDiario, $estados) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM para que Excel lea tildes
            fputcsv($out, array_merge(['Fecha', 'Día hábil'], array_values($estados), ['Total', 'Sin canceladas', 'Cupo diario', 'Diferencia']), ';');
            $todos = array_unique(array_merge($habiles, array_keys($porDia)));
            sort($todos);
            foreach ($todos as $d) {
                $e   = $porDia[$d] ?? [];
                $t   = array_sum($e);
                $sc  = $t - ($e[1] ?? 0);
                $hab = in_array($d, $habiles, true);
                $fila = [$d, $hab ? 'Sí' : 'No'];
                foreach (array_keys($estados) as $k) {
                    $fila[] = $e[$k] ?? 0;
                }
                $fila[] = $t;
                $fila[] = $sc;
                $fila[] = $hab ? round($cupoDiario) : '';
                $fila[] = $hab ? round($sc - $cupoDiario) : '';
                fputcsv($out, $fila, ';');
            }
            fclose($out);
        }, "PGP_{$f->cups}_{$f->mes}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
