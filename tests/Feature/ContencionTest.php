<?php

namespace Tests\Feature;

use App\Services\Pqrs\BdContencion;
use App\Services\Pqrs\IndicadoresPqrs;
use DateTimeImmutable;
use Tests\TestCase;

class ContencionTest extends TestCase
{
    private function csv(string $contenido): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'bdc') . '.csv';
        file_put_contents($ruta, mb_convert_encoding($contenido, 'Windows-1252', 'UTF-8'));
        config(['contencion.ruta' => $ruta]);

        return $ruta;
    }

    public function test_lee_el_csv_sin_datos_personales_y_omite_filas_vacias(): void
    {
        $this->csv("Id Caso;Fecha de Atención;Nombre Completo;Prioridad;Canal de Atención;Estado;Fecha de Respuesta\n"
            . "AFI-1;01/12/2025;ANA;3;PRESENCIAL;gestionado;05/12/2025\n"
            . "AFI-2;;;NO TOCAR;;;\n"
            . "AFI-3;2/12/2025;LUIS;1;Telefonico;;\n");

        $casos = app(BdContencion::class)->leer()['casos'];

        $this->assertCount(2, $casos);
        $this->assertSame(['id' => 'AFI-1', 'fecha' => '2025-12-01', 'prioridad' => '3', 'canal' => 'Presencial', 'cups' => '', 'servicio' => '',
            'estado' => 'Gestionado', 'respuesta' => '2025-12-05', 'dias' => 4], $casos[0]);
        $this->assertNull($casos[1]['dias']);
        $this->assertStringNotContainsString('ANA', json_encode($casos));
    }

    public function test_fechas_en_formatos_del_excel(): void
    {
        $this->assertSame('2026-07-19', BdContencion::fecha('19-jul-26')->format('Y-m-d'));
        $this->assertSame('2026-12-11', BdContencion::fecha(46367)->format('Y-m-d'));
        $this->assertNull(BdContencion::fecha('0'));
        $this->assertNull(BdContencion::fecha('31/02/2026'));
    }

    public function test_promedios_y_tiempo_de_respuesta(): void
    {
        $casos = [['fecha' => '2026-11-02', 'dias' => 1], ['fecha' => '2026-11-02', 'dias' => 5], ['fecha' => '2026-11-10', 'dias' => null]];

        $e = IndicadoresPqrs::entradas($casos, new DateTimeImmutable('2026-11-01'), new DateTimeImmutable('2026-11-14'));
        $this->assertSame(14, $e['dias']);
        $this->assertEqualsWithDelta(3 / 14, $e['porDia'], 1e-9);
        $this->assertEqualsWithDelta(1.5, $e['porSemana'], 1e-9);

        $r = IndicadoresPqrs::respuesta($casos);
        $this->assertSame(2, $r['respondidas']);
        $this->assertSame(1, $r['pendientes']);
        $this->assertEquals(3, $r['promedio']);
        $this->assertSame(1, $r['rangos']['0 a 1 día']);
        $this->assertSame(1, $r['rangos']['4 a 7 días']);
    }

    public function test_pagina_muestra_indicadores_y_menu_desplegable(): void
    {
        $this->csv("Id Caso;Fecha de Atención;Estado;Fecha de Respuesta\nAFI-1;01/11/2026;Gestionado;03/11/2026\nAFI-2;02/11/2026;;\nAFI-3;03/11/2026;Gestionado;\n");

        $this->get('/contencion?periodo=2026-11')
            ->assertOk()
            ->assertSee('PQRS · BD Contención')
            ->assertSee('Casos que entraron')
            ->assertSee('2,0 días')
            ->assertSee('AFI-2')
            ->assertSee('Pendientes por gestionar hoy')
            ->assertDontSee('AFI-3')            // gestionado aunque no tenga Fecha de Respuesta
            ->assertSee('aria-current="page"', false)->assertSee('>BD Contención</a>', false);
    }

    public function test_filtro_esta_semana_va_de_lunes_a_hoy(): void
    {
        $hoy = new \DateTimeImmutable('today', new \DateTimeZone('America/Bogota'));
        $lunes = $hoy->modify('monday this week');
        $this->csv("Id Caso;Fecha de Atención;Estado\nAFI-1;{$lunes->format('d/m/Y')};Gestionado\nAFI-2;{$lunes->modify('-1 day')->format('d/m/Y')};Gestionado\n");

        $this->get('/contencion?periodo=semana')
            ->assertOk()
            ->assertSee('Del ' . $lunes->format('d/m/Y') . ' al ' . $hoy->format('d/m/Y'))
            ->assertSee('<option value="semana" selected>', false);
    }

    public function test_sin_archivo_muestra_aviso(): void
    {
        config(['contencion.ruta' => 'C:/no/existe.xlsx']);

        $this->get('/contencion')->assertOk()->assertSee('OneDrive lo tenga sincronizado');
    }
}
