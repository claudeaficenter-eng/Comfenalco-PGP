<?php

namespace Tests;

use App\Services\Gci\GciCache;
use App\Services\Gci\GciConnection;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Carpeta temporal de caché de cada prueba (se borra al terminar). */
    protected string $dirCache;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dirCache = sys_get_temp_dir() . '/pgp-test-cache-' . uniqid();
        // Nunca usar la caché real en pruebas
        $this->app->scoped(GciCache::class, fn () => new GciCache($this->dirCache, 5, 40));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dirCache . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->dirCache);
        parent::tearDown();
    }

    /** Reemplaza GCI por un falso. */
    protected function usarGci(FakeGci $gci): FakeGci
    {
        $this->app->instance(GciConnection::class, $gci);

        return $gci;
    }
}
