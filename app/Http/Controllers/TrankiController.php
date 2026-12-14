<?php

namespace App\Http\Controllers;

use App\Services\Pqrs\IndicadoresPqrs;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class TrankiController extends Controller
{
    public function index(Request $request)
    {
        $datos = $this->datos();
        $resumen = $datos['resumen'] ?? null;
        $intento = $datos['intento'] ?? [];
        $solicitud = $request->boolean('actualizacion') ? $request->session()->get('tranki_solicitud') : null;
        $esperando = $solicitud && $solicitud['enviada'] && $solicitud['intento'] === ($intento['fecha'] ?? null);
        $enCurso = $esperando && time() - $solicitud['hora'] < 90;
        $seguimiento = match (true) {
            ! $solicitud => null,
            ! $solicitud['enviada'] => 'Windows no pudo iniciar la tarea de TRANKI.',
            $enCurso => 'Actualización solicitada. Esperando el resultado de TRANKI…',
            $esperando => 'Todavía no hay un resultado nuevo de TRANKI.',
            default => null,
        };

        $zona = new DateTimeZone('America/Bogota');
        $hoy = CarbonImmutable::today($zona);
        $detalle = isset($resumen['detalle']) ? collect($resumen['detalle'])->map(function (array $caso) use ($zona, $hoy) {
            $fecha = match (true) {
                preg_match('/^(\d{4}-\d{2}-\d{2})(?:[ T]|$)/', $caso['fecha'], $partes) === 1
                    => DateTimeImmutable::createFromFormat('!Y-m-d', $partes[1], $zona),
                preg_match('~^(\d{1,2}/\d{1,2}/\d{4})(?:\s|$)~', $caso['fecha'], $partes) === 1
                    => DateTimeImmutable::createFromFormat('!j/n/Y', $partes[1], $zona),
                default => null,
            };
            $dias = $fecha && !DateTimeImmutable::getLastErrors() && $fecha <= $hoy ? $fecha->diff($hoy)->days : null;
            return $caso + ['dias' => $dias, 'dia' => $dias === null ? null : $fecha->format('Y-m-d')];
        })->sortByDesc(fn (array $caso) => $caso['dias'] ?? -1) : null;

        // Indicadores: entradas por fecha de creación (desde la PQRS más antigua del listado hasta hoy).
        $indicadores = null;
        $conFecha = $detalle?->whereNotNull('dia')->map(fn (array $caso) => ['fecha' => $caso['dia']])->values()->all() ?? [];
        if ($conFecha) {
            $hasta = new DateTimeImmutable($hoy->format('Y-m-d'));
            $desde = new DateTimeImmutable(min(array_column($conFecha, 'fecha')));
            $indicadores = IndicadoresPqrs::entradas($conFecha, $desde, $hasta) + [
                'desde' => $desde, 'hasta' => $hasta,
                'antiguedad' => $detalle->whereNotNull('dias')->avg('dias'),
            ];
        }

        return response()->view('tranki', [
            'activo' => 'tranki', 'resumen' => $resumen, 'detalle' => $detalle,
            'tipos' => $detalle?->countBy('tipo')->sortDesc(),
            'resultado' => $intento['resultado'] ?? 'pendiente',
            'hora' => $this->hora($resumen['fecha'] ?? null),
            'horaIntento' => $this->hora($intento['fecha'] ?? null),
            'enCurso' => $enCurso, 'seguimiento' => $seguimiento, 'indicadores' => $indicadores,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function actualizar(Request $request)
    {
        $anterior = $request->session()->get('tranki_solicitud');
        if (! $anterior || time() - $anterior['hora'] >= 30) {
            $intento = $this->datos()['intento']['fecha'] ?? null;
            try {
                $enviada = Process::timeout(10)->run(['schtasks.exe', '/Run', '/TN', 'AFICENTER - TRANKI PQRS'])->successful();
            } catch (RuntimeException) {
                $enviada = false;
            }
            $request->session()->put('tranki_solicitud', ['hora' => time(), 'enviada' => $enviada, 'intento' => $intento]);
        }

        return redirect()->route('tranki', ['actualizacion' => 1], 303);
    }

    private function datos(): array
    {
        $ruta = config('tranki.resumen');
        if (! is_file($ruta)) {
            return [];
        }

        $contenido = @file_get_contents($ruta);
        $datos = $contenido === false ? null : json_decode($contenido, true);

        return is_array($datos) ? $datos : ['intento' => ['resultado' => 'error']];
    }

    private function hora(?string $fecha): ?CarbonImmutable
    {
        return $fecha ? CarbonImmutable::parse($fecha)->setTimezone('America/Bogota') : null;
    }
}
