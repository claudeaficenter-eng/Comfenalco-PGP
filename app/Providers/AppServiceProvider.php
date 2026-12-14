<?php

namespace App\Providers;

use App\Services\Gci\GciCache;
use App\Services\Gci\GciConnection;
use App\Services\Pgp\Calendario;
use App\Services\Pgp\CapacidadService;
use App\Services\Pgp\CitasService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Una conexión a GCI por petición; se abre solo si algún dato no está en caché.
        $this->app->scoped(GciConnection::class, fn () => new GciConnection(config('gci')));

        // Caché de GCI: ?actualizar=1 la ignora; guarda la hora del dato más antiguo de la petición.
        $this->app->scoped(GciCache::class, fn ($app) => new GciCache(
            storage_path('app/cache-gci'),
            (int) config('pgp.cache_minutos'),
            (int) config('pgp.cache_max_archivos'),
            $app['request']->boolean('actualizar'),
        ));

        $this->app->singleton(Calendario::class, fn () => new Calendario(config('pgp.festivos')));

        $this->app->scoped(CitasService::class, fn ($app) => new CitasService(
            $app->make(GciConnection::class),
            $app->make(Calendario::class),
            (string) config('pgp.entidad'),
            config('pgp.estados'),
        ));

        $this->app->scoped(CapacidadService::class, fn ($app) => new CapacidadService(
            $app->make(GciConnection::class),
            $app->make(Calendario::class),
        ));
    }

    public function boot(): void
    {
        //
    }
}
