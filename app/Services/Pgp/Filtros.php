<?php

namespace App\Services\Pgp;

use Illuminate\Http\Request;

/**
 * Filtros de la URL (?mes=AAAA-MM&cups=931001), validados como en filtrosPgp().
 * Un valor inválido cae al mes actual y al CUPS por defecto.
 */
final class Filtros
{
    public const GLOBAL = 'global';

    /**
     * @param  int[]  $codids
     */
    public function __construct(
        public readonly string $mes,
        public readonly string $cups,
        public readonly string $nombre,
        public readonly array $codids,
        public readonly int $cupo,
    ) {}

    public static function desdeRequest(Request $request, ?string $mesDefecto = null, bool $permitirGlobal = false): self
    {
        $todos   = config('pgp.cups');
        $defecto = (string) config('pgp.cups_defecto');

        $mesDefecto ??= date('Y-m');
        $mes  = $request->query('mes', $mesDefecto);
        $cups = $request->query('cups', $defecto);
        if (! is_string($mes) || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) {
            $mes = $mesDefecto;
        }
        if ($permitirGlobal && $cups === self::GLOBAL) {
            $codids = array_unique(array_merge(...array_column($todos, 'codids')));
            $cupo = array_sum(array_column($todos, 'cupo'));

            return new self($mes, self::GLOBAL, 'Global · Todos los CUPS', array_values($codids), $cupo);
        }
        if (! is_string($cups) || ! isset($todos[$cups])) {
            $cups = $defecto;
        }
        $c = $todos[$cups];

        return new self($mes, $cups, $c['nombre'], $c['codids'], (int) $c['cupo']);
    }

    public function esGlobal(): bool
    {
        return $this->cups === self::GLOBAL;
    }

    /** Query string para enlaces (menú, exportar, actualizar). */
    public function query(): array
    {
        return ['mes' => $this->mes, 'cups' => $this->cups];
    }

    /** Reserva de prioritarios del mes, o null si no hay dato. */
    public function prioritarios(): ?int
    {
        $p = config('pgp.prioritarios');
        if ($this->esGlobal()) {
            $reservas = $p[$this->mes] ?? [];
            $total = 0;
            foreach (array_keys(config('pgp.cups')) as $cups) {
                if (! isset($reservas[$cups])) {
                    return null;
                }
                $total += (int) $reservas[$cups];
            }

            return $total;
        }

        return isset($p[$this->mes][$this->cups]) ? (int) $p[$this->mes][$this->cups] : null;
    }
}
