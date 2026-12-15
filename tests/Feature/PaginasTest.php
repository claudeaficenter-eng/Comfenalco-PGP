<?php

namespace Tests\Feature;

use App\Services\Pgp\Filtros;
use Illuminate\Http\Request;
use RuntimeException;
use Tests\FakeGci;
use Tests\TestCase;

/** Las páginas cargan con un GCI falso y muestran los números esperados. */
class PaginasTest extends TestCase
{
    public function test_resumen_muestra_los_indicadores(): void
    {
        $this->usarGci(FakeGci::agosto2026());

        $this->get('/?mes=2026-08&cups=931001')
            ->assertOk()
            ->assertSee('7.062')                 // cupo
            ->assertSee('7.357')                 // citas agendadas (total)
            ->assertSee('3.513 válidas')
            ->assertSee('3.844 canceladas')
            ->assertSee('3.549')                 // disponibles
            ->assertSee('Disponibles sin pasar PGP')
            ->assertSee('931001 · Terapia física integral', false);
    }

    public function test_cups_elegido_queda_seleccionado(): void
    {
        $this->usarGci(FakeGci::agosto2026());

        $this->get('/?mes=2026-08&cups=937401')
            ->assertOk()
            ->assertSee('<option value="937401" selected>', false);
    }

    public function test_resumen_global_consolida_la_nota_tecnica_y_exporta_el_mes(): void
    {
        $gci = $this->usarGci(FakeGci::agosto2026());

        $this->get('/?mes=2026-08&cups=global')
            ->assertOk()
            ->assertSee('<option value="global" selected>Global · Todos los CUPS', false)
            ->assertSee('12.687')
            ->assertSee('20,9%')                 // (2.633 + 11 + 4 unidades) ÷ 12.687
            ->assertSee('3.513 válidas')
            ->assertSee('pacientes distintos (1.200)')
            ->assertSee('algún CUPS de la nota técnica')
            ->assertSee('Costo ejecutado');

        $ids = '408,810,3,816,594,813,821,815,632,814,818,819,824,820,812,825';
        $consultasCups = array_filter($gci->consultas, fn ($sql) => str_contains($sql, 'C.CITCUPSQX IN') && ! str_contains($sql, 'HISSESIONESCUPS'));
        $this->assertCount(8, $consultasCups);
        foreach ($consultasCups as $sql) {
            $this->assertStringContainsString("C.CITCUPSQX IN ($ids)", $sql);
        }

        $this->get('/exportar?mes=2026-08&cups=global')
            ->assertOk()
            ->assertDownload('PGP_global_2026-08.csv');

        $this->get('/distribucion?mes=2026-08&cups=global')
            ->assertOk()
            ->assertDontSee('<option value="global"', false)
            ->assertSee('<option value="931001" selected>', false);
    }

    public function test_reserva_global_requiere_datos_para_todos_los_cups(): void
    {
        $cupos = array_intersect_key(config('pgp.cups'), array_flip([931001, 890211]));
        $cupos[890211]['codids'][] = 408;
        config(['pgp.cups' => $cupos, 'pgp.prioritarios' => ['2026-08' => [931001 => 12]]]);
        $f = Filtros::desdeRequest(Request::create('/', 'GET', ['mes' => '2026-08', 'cups' => 'global']), permitirGlobal: true);

        $this->assertSame([408, 810], $f->codids);
        $this->assertNull($f->prioritarios());

        config(['pgp.prioritarios' => ['2026-08' => [931001 => 12, 890211 => 0, 999999 => 50]]]);
        $this->assertSame(12, $f->prioritarios());
    }

    public function test_distribucion_muestra_dias_y_jornadas(): void
    {
        $this->usarGci(FakeGci::agosto2026());

        $this->get('/distribucion?mes=2026-08&cups=931001')
            ->assertOk()
            ->assertSee('03/08')
            ->assertSee('Sáb')                   // 08/08 sale aunque no es hábil
            ->assertSee('CAP FISIOTERAPIA SUR')
            ->assertSee('ARL FISIOTERAPIA - SUR');
    }

    public function test_exportar_descarga_csv_con_bom(): void
    {
        $this->usarGci(FakeGci::agosto2026());

        $r = $this->get('/exportar?mes=2026-08&cups=931001');
        $r->assertOk()->assertDownload('PGP_931001_2026-08.csv');
        $csv = $r->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF" . 'Fecha;"Día hábil";Asignada;Cancelada', $csv);
        $this->assertStringContainsString('2026-08-03;Sí;300;50;0;0;0;0;350;300', $csv);
    }

    public function test_documentacion_y_conexion_cargan(): void
    {
        $this->usarGci(FakeGci::agosto2026());

        $this->get('/documentacion?cups=931001')->assertOk()->assertSee('Fórmulas e indicadores')->assertSee('CIT_CITA');
        $this->get('/conexion')->assertOk()->assertSee('Hora del servidor: 2026-12-03 10:00:00');
    }

    public function test_si_gci_falla_muestra_el_error_sin_romper_la_pagina(): void
    {
        $this->usarGci(new FakeGci(['SELECT' => new RuntimeException('Servidor GCI no responde')]));

        $this->get('/?mes=2026-08')->assertOk()->assertSee('No se pudo consultar GCI')->assertSee('Servidor GCI no responde');
        $this->get('/distribucion?mes=2026-08')->assertOk()->assertSee('No se pudo consultar GCI');
        $this->get('/exportar?mes=2026-08')->assertStatus(500);
    }

    public function test_filtros_invalidos_caen_a_los_valores_por_defecto(): void
    {
        $f = Filtros::desdeRequest(Request::create('/', 'GET', ['mes' => '2026-13', 'cups' => 'x']));

        $this->assertSame(date('Y-m'), $f->mes);
        $this->assertSame('931001', $f->cups);
        $this->assertSame([408], $f->codids);
        $this->assertSame(7062, $f->cupo);
    }

    public function test_ejecucion_cuenta_atendidas_y_emg_nc_en_unidades_con_su_costo(): void
    {
        $this->usarGci(FakeGci::agosto2026());

        $this->get('/?mes=2026-08&cups=930860')
            ->assertOk()
            ->assertSee('$ 668.745')            // 11 unidades × 60.795
            ->assertSee('4,4%')                 // 11 ÷ 250
            ->assertSee('$ 15.198.750 esperado') // 250 × 60.795
            ->assertDontSee('Reserva prioritarios');

        $this->get('/?mes=2026-08&cups=891509')->assertOk()->assertSee('$ 179.904'); // 4 × 44.976
        $this->get('/?mes=2026-08&cups=931001')->assertOk()->assertSee('$ 39.318.589'); // 2.633 × 14.933
    }
}
