<?php

namespace App\Http\Controllers;

use App\Services\Pgp\Calendario;
use App\Services\Pgp\CitasService;
use App\Services\Pgp\Filtros;
use Illuminate\Http\Request;

/**
 * Documentación del dashboard. Las tablas de CUPS, estados, festivos y el SQL del filtro base
 * se generan desde la configuración real; el resto es texto en la vista.
 */
class DocumentacionController extends Controller
{
    public function __invoke(Request $request, Calendario $cal, CitasService $citas)
    {
        $f = Filtros::desdeRequest($request);
        $habiles = $cal->diasHabiles($f->mes);

        return view('documentacion', [
            'f'          => $f,
            'habiles'    => count($habiles),
            'cupoDiario' => count($habiles) ? $f->cupo / count($habiles) : 0,
            'sqlBase'    => preg_replace('/^ {8}/m', '', $citas->fromCitasPgp($f->codids, $f->mes)),
            'festivos'   => $cal->festivos(),
            'ultimoFest' => max($cal->festivos()),
        ]);
    }
}
