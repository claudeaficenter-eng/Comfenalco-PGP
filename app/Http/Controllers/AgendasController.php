<?php

namespace App\Http\Controllers;

use App\Services\Gci\GciCache;
use App\Services\Pgp\AgendasService;
use App\Services\Pgp\Filtros;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use PDOException;

class AgendasController extends Controller
{
    public function __invoke(Request $request, AgendasService $agendas, GciCache $cache)
    {
        $f = Filtros::desdeRequest($request, config('agendas.mes_piloto'));
        $sedes = ['norte' => 'Norte', 'sur' => 'Sur', 'sin-sede' => 'Sin sede identificada'];
        $sede = $request->query('sede', '');
        if (! is_string($sede) || ! isset($sedes[$sede])) {
            $sede = '';
        }

        $ahora = CarbonImmutable::now('America/Bogota');
        $mes = null;
        try {
            $mes = $cache->recordar("agendas-comfenalco|{$f->mes}", fn () => $agendas->consultar($f->mes));
        } catch (PDOException $e) {
            report($e);
        }

        $datos = $agendas->paraServicio($mes ?? ['capacidad' => [], 'citas' => []], $f->cups, $ahora);
        $detalle = array_filter($datos['detalle'], fn ($fila) => $sede === '' || ($fila['sede'] ?: 'sin-sede') === $sede);
        $consulta = $mes === null ? null : CarbonImmutable::createFromTimestamp($cache->horaDatos(), 'America/Bogota');
        $referencia = nombreMes(config('agendas.mes_referencia'));

        return view('agendas', compact('f', 'sedes', 'sede', 'mes', 'datos', 'detalle', 'consulta', 'referencia'));
    }
}
