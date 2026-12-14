<?php

namespace App\Services\Gci;

use PDO;

/**
 * Conexión de solo lectura a GCI (Firebird, dialecto 1), portada de conexionGCI().
 *
 * No se usa Eloquent ni el query builder: no hay driver oficial de Firebird para Laravel
 * y el dialecto 1 tiene reglas que un generador de SQL no conoce:
 *  - Fechas por rango de timestamp; no usar CAST(... AS DATE) ni CURRENT_DATE.
 *  - PDO devuelve los nombres de columna en MAYÚSCULAS.
 *
 * La conexión se abre la primera vez que se necesita (si todo está en caché, nunca se abre).
 */
class GciConnection
{
    private ?PDO $pdo = null;

    public function __construct(private readonly array $config) {}

    public function pdo(): PDO
    {
        if ($this->pdo === null) {
            $c = $this->config;
            $dsn = sprintf('firebird:dbname=%s/%s:%s;charset=%s', $c['host'], $c['port'], $c['database'], $c['charset']);
            $this->pdo = new PDO($dsn, $c['username'], $c['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_CASE               => PDO::CASE_UPPER,
            ]);
        }

        return $this->pdo;
    }

    /**
     * Ejecuta una consulta de lectura y devuelve todas las filas.
     *
     * @return array<int, array<string, mixed>>
     */
    public function select(string $sql): array
    {
        return $this->pdo()->query($sql)->fetchAll();
    }
}
