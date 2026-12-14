<?php

namespace Tests\Feature;

use App\Console\Commands\DescargarContencion;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DescargarContencionTest extends TestCase
{
    public function test_arma_el_enlace_de_descarga(): void
    {
        $this->assertSame('https://x.sharepoint.com/:x:/g/a/B?e=1&download=1', DescargarContencion::enlaceDescarga('https://x.sharepoint.com/:x:/g/a/B?e=1'));
        $this->assertSame('https://x.sharepoint.com/:x:/g/a/B?download=1', DescargarContencion::enlaceDescarga('https://x.sharepoint.com/:x:/g/a/B'));
        $this->assertSame('https://x.sharepoint.com/a?e=1&download=1', DescargarContencion::enlaceDescarga('https://x.sharepoint.com/a?e=1&download=0'));
    }

    public function test_guarda_solo_si_llega_un_excel(): void
    {
        $destino = sys_get_temp_dir() . '/bdc-' . uniqid() . '.xlsx';
        file_put_contents($destino, 'anterior');
        config(['contencion.url' => 'https://x.sharepoint.com/a', 'contencion.ruta' => $destino]);

        $xlsx = sys_get_temp_dir() . '/bdc-fuente-' . uniqid() . '.xlsx';
        $w = new \OpenSpout\Writer\XLSX\Writer();
        $w->openToFile($xlsx);
        $w->addRow(\OpenSpout\Common\Entity\Row::fromValues(['Id Caso', 'Fecha de Atención']));
        $w->addRow(\OpenSpout\Common\Entity\Row::fromValues(['AFI-1', '01/11/2026']));
        $w->close();
        $excel = file_get_contents($xlsx);
        unlink($xlsx);

        Http::fake(['*' => Http::sequence()->push('<html>Iniciar sesión</html>')->push($excel)]);
        $this->artisan('contencion:descargar')->assertFailed();
        $this->assertSame('anterior', file_get_contents($destino));

        $this->artisan('contencion:descargar')->assertSuccessful();
        $this->assertSame($excel, file_get_contents($destino));
        unlink($destino);
    }
}
