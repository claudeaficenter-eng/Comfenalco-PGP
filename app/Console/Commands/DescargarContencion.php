<?php

namespace App\Console\Commands;

use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Descarga la BD Contención desde el enlace compartido de OneDrive/SharePoint (acceso con el vínculo, sin iniciar sesión)
 * y la guarda en BD_CONTENCION_RUTA. Solo reemplaza el archivo si lo descargado es un Excel válido.
 * Lo ejecuta la tarea de Windows «AFICENTER - BD Contencion».
 */
class DescargarContencion extends Command
{
    protected $signature = 'contencion:descargar';

    protected $description = 'Descarga el Excel de la BD Contención desde el enlace compartido de OneDrive';

    public function handle(): int
    {
        $enlace = (string) config('contencion.url');
        $destino = (string) config('contencion.ruta');
        if ($enlace === '' || $destino === '') {
            $this->error('Configura BD_CONTENCION_URL y BD_CONTENCION_RUTA en el archivo .env.');

            return self::FAILURE;
        }

        try {
            $respuesta = Http::withOptions(['cookies' => new CookieJar(), 'allow_redirects' => ['max' => 10]])
                ->withUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36')
                ->timeout(120)
                ->get(self::enlaceDescarga($enlace));
        } catch (Throwable $e) {
            $this->error('No se pudo conectar con OneDrive: ' . $e->getMessage());

            return self::FAILURE;
        }

        $cuerpo = $respuesta->body();
        // Un .xlsx es un ZIP: empieza por «PK». Si llega HTML, el enlace pide iniciar sesión o ya no es público.
        if (! $respuesta->successful() || ! str_starts_with($cuerpo, "PK\x03\x04")) {
            $this->error('OneDrive no entregó el Excel (HTTP ' . $respuesta->status() . '). Revisa que el enlace siga abriendo sin iniciar sesión.');

            return self::FAILURE;
        }

        if (! is_dir(dirname($destino))) {
            mkdir(dirname($destino), 0775, true);
        }
        $temporal = $destino . '.descargando';
        file_put_contents($temporal, $cuerpo);
        if (! @rename($temporal, $destino)) { // en Windows falla si alguien tiene el archivo abierto
            @unlink($temporal);
            $this->error('No se pudo reemplazar el archivo local; ¿está abierto en Excel?');

            return self::FAILURE;
        }

        try {
            app(\App\Services\Pqrs\BdContencion::class)->leer(); // deja la caché lista: leer 18 MB tarda ~8 s
        } catch (Throwable $e) {
            $this->error('Se descargó el archivo, pero no se pudo leer: ' . $e->getMessage());

            return self::FAILURE;
        }
        $this->info('BD Contención descargada: ' . number_format(strlen($cuerpo) / 1024, 0, ',', '.') . ' KB.');

        return self::SUCCESS;
    }

    /** Agrega download=1 al enlace compartido para recibir el archivo en vez del visor web. */
    public static function enlaceDescarga(string $enlace): string
    {
        $enlace = preg_replace('/([?&])download=\d/', '$1', $enlace);
        $enlace = rtrim($enlace, '?&');

        return $enlace . (str_contains($enlace, '?') ? '&' : '?') . 'download=1';
    }
}
