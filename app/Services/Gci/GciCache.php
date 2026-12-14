<?php

namespace App\Services\Gci;

/**
 * Caché en archivos de los resultados de GCI (portada de enCache / limpiarCache / horaDatos).
 *
 * - Un resultado se reutiliza durante $minutos; luego se vuelve a consultar GCI.
 * - Con ?actualizar=1 se ignora lo guardado ($refrescar).
 * - Si la consulta falla no se guarda nada.
 * - Cada vez que se consulta GCI se borran los vencidos, los temporales huérfanos
 *   y, si quedan más de $maxArchivos, los más viejos.
 *
 * Se usa esta caché propia (y no la de Laravel) porque la de Laravel no limpia sola los vencidos.
 */
class GciCache
{
    /** Hora del dato más antiguo mostrado en la petición actual. */
    private ?int $horaDatos = null;

    public function __construct(
        private readonly string $dir,
        private readonly int $minutos,
        private readonly int $maxArchivos,
        private readonly bool $refrescar = false,
    ) {}

    public function minutos(): int
    {
        return $this->minutos;
    }

    /** Hora (timestamp) del dato más antiguo usado en esta petición, o null si no se usó ninguno. */
    public function horaDatos(): ?int
    {
        return $this->horaDatos;
    }

    /**
     * Devuelve el valor guardado para $clave si está vigente; si no, ejecuta $fn, lo guarda y lo devuelve.
     */
    public function recordar(string $clave, callable $fn): mixed
    {
        $arch = $this->dir . '/' . md5($clave) . '.dat';
        $ttl  = $this->minutos * 60;

        if (! $this->refrescar && is_file($arch) && time() - filemtime($arch) < $ttl) {
            $d = @unserialize((string) file_get_contents($arch), ['allowed_classes' => false]);
            if (is_array($d) && array_key_exists('v', $d)) {
                $this->marcar(filemtime($arch));

                return $d['v'];
            }
        }

        $v = $fn();
        if (! is_dir($this->dir)) {
            @mkdir($this->dir, 0775, true);
        }
        $this->limpiar();
        $tmp = $arch . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, serialize(['v' => $v])) !== false) {
            @rename($tmp, $arch);
        }
        $this->marcar(time());

        return $v;
    }

    /** Borra vencidos, temporales huérfanos y, si sobran, los más viejos. */
    public function limpiar(): void
    {
        $ttl = $this->minutos * 60;
        $vigentes = [];
        foreach (glob($this->dir . '/*') ?: [] as $f) {
            $ext = pathinfo($f, PATHINFO_EXTENSION);
            if ($ext !== 'dat' && $ext !== 'tmp') {
                continue;   // no tocar .gitignore
            }
            $m = @filemtime($f);
            if ($m === false) {
                continue;
            }
            if (time() - $m >= $ttl || ($ext === 'tmp' && time() - $m > 60)) {
                @unlink($f);
            } elseif ($ext === 'dat') {
                $vigentes[$f] = $m;
            }
        }
        if (count($vigentes) >= $this->maxArchivos) {
            asort($vigentes);   // más viejos primero
            foreach (array_slice(array_keys($vigentes), 0, count($vigentes) - $this->maxArchivos + 1) as $f) {
                @unlink($f);
            }
        }
    }

    private function marcar(int $t): void
    {
        if ($this->horaDatos === null || $t < $this->horaDatos) {
            $this->horaDatos = $t;
        }
    }
}
