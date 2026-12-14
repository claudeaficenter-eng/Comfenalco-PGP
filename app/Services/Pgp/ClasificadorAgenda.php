<?php

namespace App\Services\Pgp;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDOException;

class ClasificadorAgenda
{
    /** Lee únicamente la clave, el servicio y la sede de cada convención. */
    public function cargar(): ?array
    {
        if (! config('database.connections.convenciones.host') || ! config('database.connections.convenciones.username')) {
            return null;
        }

        try {
            $filas = DB::connection('convenciones')->table('convenciones')
                ->get(['jornada_especialista', 'servicio_con_val', 'sede']);
        } catch (QueryException|PDOException) {
            return null;
        }

        $indice = [];
        foreach ($filas as $fila) {
            $clave = $this->clave((string) $fila->jornada_especialista);
            $datos = [
                'servicio' => $this->normalizar((string) $fila->servicio_con_val),
                'sede' => $this->sede((string) $fila->sede),
            ];
            $indice[$clave][$datos['servicio'].'|'.$datos['sede']] = $datos;
        }

        return $indice;
    }

    /** Un grupo compartido tiene una sola clave de capacidad, aunque contenga varios CUPS. */
    public function clasificar(string $jornada, string $especialista, array $indice): array
    {
        $nombre = $this->normalizar($jornada);
        $sinPrefijo = preg_replace('/^(CAP|ARL) /', '', $nombre);
        $sede = $this->sede($nombre);
        $claves = [$this->clave($nombre.$especialista)];
        if (str_starts_with($nombre, 'CAP ')) {
            $claves[] = $this->clave($sinPrefijo.$especialista);
        }
        foreach ($claves as $clave) {
            $coincidencias = $indice[$clave] ?? [];
            if (count($coincidencias) !== 1) {
                continue;
            }
            $convencion = reset($coincidencias);
            $sede = $convencion['sede'] ?: $sede;
            if ($convencion['servicio'] !== '') {
                $servicio = config('agendas.servicios')[$convencion['servicio']] ?? 'fuera';

                return ['servicio' => (string) $servicio, 'sede' => $sede];
            }
        }

        foreach (config('agendas.jornadas') as $servicio => $nombres) {
            if (in_array($sinPrefijo, $nombres, true)) {
                return ['servicio' => (string) $servicio, 'sede' => $sede];
            }
        }
        foreach (config('agendas.prefijos_jornada') as $servicio => $prefijos) {
            if (Str::startsWith($sinPrefijo, $prefijos)) {
                return ['servicio' => $servicio, 'sede' => $sede];
            }
        }

        return ['servicio' => null, 'sede' => $sede];
    }

    private function sede(string $texto): string
    {
        $texto = $this->normalizar($texto);

        return preg_match('/\b(NORTE|SUR)\b/', $texto, $coincidencia) ? strtolower($coincidencia[1]) : '';
    }

    private function clave(string $texto): string
    {
        return str_replace(' ', '', $this->normalizar($texto));
    }

    private function normalizar(string $texto): string
    {
        return trim(preg_replace('/[^A-Z0-9]+/', ' ', strtoupper(Str::ascii($texto))));
    }
}
