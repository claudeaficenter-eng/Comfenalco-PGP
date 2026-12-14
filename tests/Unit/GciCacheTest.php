<?php

namespace Tests\Unit;

use App\Services\Gci\GciCache;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class GciCacheTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/pgp-cache-unit-' . uniqid();
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->dir);
    }

    public function test_reutiliza_el_valor_guardado(): void
    {
        $cache = new GciCache($this->dir, 5, 40);
        $llamadas = 0;
        $fn = function () use (&$llamadas) { $llamadas++; return ['n' => 42]; };

        $this->assertSame(['n' => 42], $cache->recordar('a', $fn));
        $this->assertSame(['n' => 42], (new GciCache($this->dir, 5, 40))->recordar('a', $fn));
        $this->assertSame(1, $llamadas);
        $this->assertNotNull($cache->horaDatos());
    }

    public function test_actualizar_ignora_lo_guardado(): void
    {
        (new GciCache($this->dir, 5, 40))->recordar('a', fn () => 'viejo');

        $this->assertSame('nuevo', (new GciCache($this->dir, 5, 40, true))->recordar('a', fn () => 'nuevo'));
    }

    public function test_si_la_consulta_falla_no_guarda_nada(): void
    {
        $cache = new GciCache($this->dir, 5, 40);
        try {
            $cache->recordar('a', fn () => throw new RuntimeException('GCI caído'));
            $this->fail('Debió propagar la excepción');
        } catch (RuntimeException) {
        }

        $this->assertSame([], glob($this->dir . '/*.dat'));
    }

    public function test_limpia_vencidos_temporales_y_respeta_el_tope(): void
    {
        // 3 vencidos, 1 temporal huérfano y 5 vigentes; tope de 4 archivos
        for ($i = 0; $i < 3; $i++) {
            touch("$this->dir/vencido$i.dat", time() - 600);
        }
        touch("$this->dir/huerfano.dat.123.tmp", time() - 120);
        for ($i = 0; $i < 5; $i++) {
            touch("$this->dir/vigente$i.dat", time() - 100 + $i);
        }
        touch("$this->dir/.gitignore", time() - 9999);

        (new GciCache($this->dir, 5, 4))->limpiar();

        $quedan = array_map('basename', glob($this->dir . '/*.dat'));
        sort($quedan);
        // Quedan los 3 vigentes más nuevos (deja espacio para el que se va a escribir)
        $this->assertSame(['vigente2.dat', 'vigente3.dat', 'vigente4.dat'], $quedan);
        $this->assertFileDoesNotExist("$this->dir/huerfano.dat.123.tmp");
        $this->assertFileExists("$this->dir/.gitignore");
    }
}
