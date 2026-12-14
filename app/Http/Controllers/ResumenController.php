<?php

namespace App\Http\Controllers;

use App\Services\Gci\GciCache;
use App\Services\Pgp\Calendario;
use App\Services\Pgp\CapacidadService;
use App\Services\Pgp\CitasService;
use App\Services\Pgp\Filtros;
use App\Services\Pgp\Indicadores;
use Illuminate\Http\Request;
use Throwable;

/** Resumen mensual de citas de Comfenalco contra el cupo de la nota técnica, por CUPS o global. */
class ResumenController extends Controller
{
    public function __invoke(Request $request, CitasService $citas, CapacidadService $capacidad, Calendario $cal, GciCache $cache)
    {
        $f = Filtros::desdeRequest($request, permitirGlobal: true);

        try {
            // GCI solo se consulta si algún dato no está en caché
            $ids    = $f->codids;
            $mesAnt = $cal->mesAnterior($f->mes);
            $act    = $cache->recordar("resumen|{$f->cups}|{$f->mes}", fn () => $citas->resumenMes($ids, $f->mes));
            $ant    = $cache->recordar("resumen|{$f->cups}|$mesAnt", fn () => $citas->resumenMes($ids, $mesAnt));
            $porDia = $cache->recordar("dias|{$f->cups}|{$f->mes}", fn () => $citas->citasPorDia($ids, $f->mes));
            $cap    = $cache->recordar("capacidad|{$f->cups}|{$f->mes}", fn () => $capacidad->capacidadAgenda($ids, $f->mes));
            // EMG y neuroconducción se facturan por extremidad/nervio: se miden juntos en unidades, no en citas.
            $electro = null;
            if (in_array($f->cups, ['930860', '891509'], true)) {
                $emgNc   = [config('pgp.cups.930860'), config('pgp.cups.891509')];
                $u       = $cache->recordar("unidades-electro|{$f->mes}", fn () => $citas->unidadesElectro(array_merge(...array_column($emgNc, 'codids')), $f->mes));
                $electro = ['atendidas' => $u[2], 'programadas' => $u[0], 'cupo' => array_sum(array_column($emgNc, 'cupo'))];
            }
        } catch (Throwable $e) {
            return view('resumen', ['f' => $f, 'error' => $e->getMessage()]);
        }

        $ind = Indicadores::resumen($f->cupo, $f->prioritarios(), $act, $ant, $porDia, $cap, $cal->diasHabiles($f->mes), date('Y-m-d'));

        return view('resumen', ['f' => $f, 'error' => null, 'act' => $act, 'ant' => $ant, 'cap' => $cap, 'ind' => $ind, 'electro' => $electro]);
    }
}
