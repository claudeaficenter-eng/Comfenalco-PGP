<?php

namespace App\Http\Controllers;

use App\Services\Pqrs\BdContencion;
use App\Services\Pqrs\IndicadoresPqrs;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;
use RuntimeException;

class ContencionController extends Controller
{
    public function __invoke(Request $request, BdContencion $bd)
    {
        try {
            $datos = $bd->leer();
        } catch (RuntimeException $e) {
            return view('contencion', ['activo' => 'contencion', 'error' => $e->getMessage()]);
        }

        $hoy = new DateTimeImmutable('today', new DateTimeZone('America/Bogota'));
        $casos = $datos['casos'];
        $meses = array_unique(array_map(fn ($c) => substr($c['fecha'], 0, 7), $casos));
        rsort($meses);

        // Periodo: esta semana (lunes a hoy), últimos N días, un mes (AAAA-MM) o todo.
        $periodo = (string) $request->query('periodo', '30');
        if (preg_match('/^\d{4}-\d{2}$/', $periodo) && in_array($periodo, $meses, true)) {
            $desde = new DateTimeImmutable("$periodo-01");
            $hasta = min($desde->modify('last day of this month'), $hoy);
        } elseif ($periodo === 'semana') {
            $desde = $hoy->modify('monday this week');
            $hasta = $hoy;
        } elseif ($periodo === 'todo' && $casos) {
            $desde = new DateTimeImmutable(min(array_column($casos, 'fecha')));
            $hasta = $hoy;
        } else {
            $periodo = in_array($periodo, ['30', '90', '365'], true) ? $periodo : '30';
            $hasta = $hoy;
            $desde = $hoy->modify('-' . ((int) $periodo - 1) . ' days');
        }
        $enPeriodo = array_values(array_filter($casos, fn ($c) => $c['fecha'] >= $desde->format('Y-m-d') && $c['fecha'] <= $hasta->format('Y-m-d')));

        // Pendiente = lo que el Excel marca como no gestionado, de cualquier fecha (es lo que queda hoy).
        $pendientes = collect($casos)->where('estado', '!=', 'Gestionado')
            ->map(fn ($c) => $c + ['espera' => (int) (new DateTimeImmutable($c['fecha']))->diff($hoy)->days])
            ->sortByDesc('espera')->values();

        return view('contencion', [
            'activo' => 'contencion',
            'error' => null,
            'archivo' => $datos['archivo'],
            'modificado' => (new DateTimeImmutable('@' . $datos['modificado']))->setTimezone(new DateTimeZone('America/Bogota')),
            'periodo' => $periodo,
            'meses' => $meses,
            'desde' => $desde,
            'hasta' => $hasta,
            'entradas' => IndicadoresPqrs::entradas($enPeriodo, $desde, $hasta),
            'respuesta' => IndicadoresPqrs::respuesta($enPeriodo),
            'canales' => IndicadoresPqrs::porCampo($enPeriodo, 'canal'),
            'prioridades' => IndicadoresPqrs::porCampo(array_map(fn ($c) => ['p' => $c['prioridad'] === '' ? 'Sin prioridad' : 'Prioridad ' . $c['prioridad']] , $enPeriodo), 'p'),
            'pendientes' => $pendientes,
            // Tienen Fecha de Respuesta, pero anterior a la de atención: no entran al tiempo de respuesta.
            'gestionadosSinFecha' => collect($enPeriodo)->where('estado', 'Gestionado')->whereNull('respuesta')->count(),
            'fechasErradas' => collect($enPeriodo)->whereNotNull('respuesta')->whereNull('dias')->count(),
        ]);
    }
}
