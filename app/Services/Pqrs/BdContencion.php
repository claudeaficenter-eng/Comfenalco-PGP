<?php

namespace App\Services\Pqrs;

use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;

/**
 * Lee la "BD AFICENTER CONTENCIÓN" (pre-quejas que llegan antes de volverse queja o tutela).
 * Fuente: el Excel compartido en OneDrive, sincronizado en este equipo (o una copia CSV).
 * Solo conserva campos para indicadores: no guarda nombre, documento, teléfono ni correo.
 */
class BdContencion
{
    /** Columna del archivo (normalizada) => clave interna. */
    private const COLUMNAS = [
        'id caso' => 'id',
        'fecha de atencion' => 'fecha',
        'prioridad' => 'prioridad',
        'canal de atencion' => 'canal',
        'cups del tums' => 'cups',
        'descripcion del tums' => 'servicio',
        'estado' => 'estado',
        'fecha de respuesta' => 'respuesta',
    ];

    private const MESES = ['ene' => 1, 'feb' => 2, 'mar' => 3, 'abr' => 4, 'may' => 5, 'jun' => 6,
        'jul' => 7, 'ago' => 8, 'sep' => 9, 'set' => 9, 'oct' => 10, 'nov' => 11, 'dic' => 12];

    /**
     * @return array{casos: list<array>, archivo: string, modificado: int}
     * @throws RuntimeException si no hay ruta configurada o el archivo no se puede leer
     */
    public function leer(): array
    {
        $ruta = (string) config('contencion.ruta');
        if ($ruta === '') {
            throw new RuntimeException('Falta configurar BD_CONTENCION_RUTA en el archivo .env.');
        }
        if (! is_file($ruta)) {
            throw new RuntimeException('No se encontró el archivo de la BD Contención. Revisa que OneDrive lo tenga sincronizado en este equipo.');
        }

        $modificado = (int) filemtime($ruta);
        $clave = 'bd-contencion:v2:' . md5($ruta . '|' . $modificado . '|' . filesize($ruta));

        $casos = Cache::remember($clave, now()->addDay(), function () use ($ruta) {
            $filas = str_ends_with(strtolower($ruta), '.csv') ? $this->filasCsv($ruta) : $this->filasXlsx($ruta);

            return $this->casos($filas);
        });

        return ['casos' => $casos, 'archivo' => basename($ruta), 'modificado' => $modificado];
    }

    /** @param iterable<array> $filas primera fila = encabezados */
    public function casos(iterable $filas): array
    {
        $indice = null;
        $casos = [];
        foreach ($filas as $fila) {
            if ($indice === null) {
                $indice = [];
                foreach ($fila as $i => $titulo) {
                    $clave = self::COLUMNAS[self::normalizar((string) $titulo)] ?? null;
                    if ($clave && ! isset($indice[$clave])) {
                        $indice[$clave] = $i;
                    }
                }
                if (! isset($indice['fecha'])) {
                    throw new RuntimeException('El archivo no tiene la columna «Fecha de Atención».');
                }
                continue;
            }

            $valor = fn (string $clave) => isset($indice[$clave]) ? ($fila[$indice[$clave]] ?? null) : null;
            $fecha = self::fecha($valor('fecha'));
            if (! $fecha) {
                continue; // filas preparadas con Id pero sin caso
            }
            $respuesta = self::fecha($valor('respuesta'));
            $dias = $respuesta && $respuesta >= $fecha ? (int) $fecha->diff($respuesta)->days : null;

            $casos[] = [
                'id' => self::texto($valor('id')),
                'fecha' => $fecha->format('Y-m-d'),
                'prioridad' => self::texto($valor('prioridad')),
                'canal' => mb_convert_case(mb_strtolower(self::texto($valor('canal'))), MB_CASE_TITLE) ?: 'Sin canal',
                'cups' => self::texto($valor('cups')),
                'servicio' => self::texto($valor('servicio')),
                'estado' => self::estado(self::texto($valor('estado'))),
                'respuesta' => $respuesta?->format('Y-m-d'),
                'dias' => $dias,
            ];
        }

        return $casos;
    }

    private function filasCsv(string $ruta): \Generator
    {
        $contenido = (string) file_get_contents($ruta);
        $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido);
        if (! mb_check_encoding($contenido, 'UTF-8')) {
            $contenido = mb_convert_encoding($contenido, 'UTF-8', 'Windows-1252');
        }
        $primera = strtok($contenido, "\n");
        $separador = substr_count($primera, ';') >= substr_count($primera, ',') ? ';' : ',';

        $h = fopen('php://temp', 'r+');
        fwrite($h, $contenido);
        rewind($h);
        while (($fila = fgetcsv($h, 0, $separador)) !== false) {
            yield $fila;
        }
        fclose($h);
    }

    private function filasXlsx(string $ruta): \Generator
    {
        $opciones = new Options();
        $opciones->SHOULD_PRESERVE_EMPTY_ROWS = false;
        $lector = new Reader($opciones);
        $lector->open($ruta);
        try {
            $buscada = self::normalizar((string) config('contencion.hoja'));
            $elegida = null;
            foreach ($lector->getSheetIterator() as $hoja) {
                $elegida ??= $hoja;
                if (self::normalizar($hoja->getName()) === $buscada) {
                    $elegida = $hoja;
                    break;
                }
            }
            foreach ($elegida?->getRowIterator() ?? [] as $fila) {
                // El Id del caso es una fórmula en el Excel: se toma el resultado, no la fórmula.
                yield array_map(fn ($c) => $c instanceof FormulaCell ? $c->getComputedValue() : $c->getValue(), $fila->getCells());
            }
        } finally {
            $lector->close();
        }
    }

    public static function fecha(mixed $valor): ?DateTimeImmutable
    {
        if ($valor instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($valor)->setTime(0, 0);
        }
        if (is_int($valor) || is_float($valor)) { // número de serie de Excel
            return $valor > 20000 && $valor < 80000
                ? (new DateTimeImmutable('1899-12-30'))->modify('+' . (int) $valor . ' days')
                : null;
        }
        $texto = trim((string) $valor);
        if (preg_match('~^(\d{1,2})/(\d{1,2})/(\d{4})~', $texto, $p) && checkdate((int) $p[2], (int) $p[1], (int) $p[3])) {
            return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $p[3], $p[2], $p[1]));
        }
        if (preg_match('~^(\d{4})-(\d{2})-(\d{2})~', $texto, $p) && checkdate((int) $p[2], (int) $p[3], (int) $p[1])) {
            return new DateTimeImmutable("$p[1]-$p[2]-$p[3]");
        }
        if (preg_match('~^(\d{1,2})-([a-z]{3})\.?-(\d{2,4})$~i', $texto, $p) && isset(self::MESES[strtolower($p[2])])) {
            $anio = strlen($p[3]) === 2 ? 2000 + (int) $p[3] : (int) $p[3];
            $mes = self::MESES[strtolower($p[2])];
            return checkdate($mes, (int) $p[1], $anio) ? new DateTimeImmutable(sprintf('%04d-%02d-%02d', $anio, $mes, $p[1])) : null;
        }

        return null;
    }

    private static function estado(string $estado): string
    {
        $estado = mb_strtolower($estado);

        return $estado === '' ? 'Sin estado' : mb_strtoupper(mb_substr($estado, 0, 1)) . mb_substr($estado, 1);
    }

    private static function texto(mixed $valor): string
    {
        return $valor instanceof DateTimeInterface ? $valor->format('Y-m-d') : trim(preg_replace('/\s+/u', ' ', (string) $valor));
    }

    private static function normalizar(string $texto): string
    {
        $texto = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $texto)));

        return strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n']);
    }
}
