<?php

namespace App\Http\Controllers;

use App\Services\Gci\GciConnection;
use App\Services\Pgp\Filtros;
use Illuminate\Http\Request;
use Throwable;

/** Diagnóstico de la conexión a GCI (portado de dashboard-pgp/public/prueba.php). */
class ConexionController extends Controller
{
    public function __invoke(Request $request, GciConnection $gci)
    {
        $f = Filtros::desdeRequest($request);
        $pruebas = [];

        $ext = extension_loaded('pdo_firebird');
        $pruebas[] = [$ext, 'Extensión pdo_firebird', $ext ? 'cargada' : 'NO cargada (Laragon → Menú → PHP → Extensiones)'];

        if ($ext) {
            try {
                $r = $gci->select('SELECT CURRENT_TIMESTAMP AS AHORA FROM RDB$DATABASE')[0];
                $pruebas[] = [true, 'Conexión a GCI', 'Hora del servidor: ' . $r['AHORA']];

                try {
                    $d = $gci->select('SELECT MON$SQL_DIALECT AS DIALECTO FROM MON$DATABASE')[0];
                    $pruebas[] = [true, 'Dialecto SQL de la base', (string) $d['DIALECTO']];
                } catch (Throwable) {
                    // Si el usuario no puede leer MON$DATABASE, se omite
                }

                // Rango con 'TODAY'/'TOMORROW': compatible con dialecto 1
                $t = $gci->select("SELECT COUNT(*) AS TOTAL FROM CIT_CITA
                                    WHERE CITFECHACREA >= CAST('TODAY' AS TIMESTAMP)
                                      AND CITFECHACREA <  CAST('TOMORROW' AS TIMESTAMP)")[0];
                $pruebas[] = [true, 'Lectura de CIT_CITA', 'Citas creadas hoy: ' . n0($t['TOTAL'])];
            } catch (Throwable $e) {
                $pruebas[] = [false, 'Error', $e->getMessage()];
            }
        }

        return view('conexion', ['f' => $f, 'pruebas' => $pruebas, 'php' => PHP_VERSION]);
    }
}
