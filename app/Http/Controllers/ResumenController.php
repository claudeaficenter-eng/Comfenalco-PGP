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
            // Ejecutado = atendido (EMG y NC en unidades de HISSESIONESCUPS); el costo usa el valor unitario de la nota técnica.
            $lista  = $f->esGlobal() ? array_map('strval', array_keys(config('pgp.cups'))) : [$f->cups];
            $ejec   = $cache->recordar("ejecutadas|{$f->cups}|{$f->mes}", fn () => $citas->ejecutadasPorCups($lista, $f->mes));
            $ejecAn = $cache->recordar("ejecutadas|{$f->cups}|$mesAnt", fn () => $citas->ejecutadasPorCups($lista, $mesAnt));
        } catch (Throwable $e) {
            return view('resumen', ['f' => $f, 'error' => $e->getMessage()]);
        }

        $act['ejecutadas'] = array_sum($ejec);
        $ant['ejecutadas'] = array_sum($ejecAn);
        $costo = ['ejecutado' => 0, 'esperado' => 0];
        foreach ($ejec as $cups => $n) {
            $costo['ejecutado'] += $n * config("pgp.cups.$cups.valor");
            $costo['esperado']  += config("pgp.cups.$cups.cupo") * config("pgp.cups.$cups.valor");
        }

        $ind = Indicadores::resumen($f->cupo, $f->prioritarios(), $act, $ant, $porDia, $cap, $cal->diasHabiles($f->mes), date('Y-m-d'));

        return view('resumen', ['f' => $f, 'error' => null, 'act' => $act, 'ant' => $ant, 'cap' => $cap, 'ind' => $ind, 'costo' => $costo]);
    }
}
