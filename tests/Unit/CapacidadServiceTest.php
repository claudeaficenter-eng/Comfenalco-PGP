<?php

namespace Tests\Unit;

use App\Services\Pgp\Calendario;
use App\Services\Pgp\CapacidadService;
use PHPUnit\Framework\TestCase;
use Tests\FakeGci;

class CapacidadServiceTest extends TestCase
{
    public function test_clasifica_espacios_bloqueado_asignado_y_libre(): void
    {
        $cap = (new CapacidadService(FakeGci::agosto2026(), new Calendario([])))->capacidadAgenda([408], '2026-08');

        // 08:00 bloqueado (aunque tiene cita) · 08:20 con cita (hora con espacio al final) · 08:40 libre
        $this->assertSame(['jornadas' => 1, 'aperturados' => 3, 'bloqueados' => 1, 'ocupados' => 1, 'disponibles' => 1], $cap);
    }

    public function test_sin_citas_en_el_mes_usa_las_jornadas_del_mes_anterior(): void
    {
        $gci = new FakeGci([
            "C.CITFECHA >= '2027-02-01" => [],              // jornadas de febrero: ninguna
            "C.CITFECHA >= '2027-01-01" => [['J' => 6]],    // jornadas de enero
            'FROM CIT_BLOQUEOHORA H' => [],
            'FROM CIT_CITA E' => [],
            'CIT_HORARIOSDET' => [['J' => 6, 'E' => 1, 'F' => '2027-02-01 00:00:00', 'H' => '07:00']],
        ]);
        $cap = (new CapacidadService($gci, new Calendario([])))->capacidadAgenda([408], '2027-02');

        $this->assertSame(1, $cap['aperturados']);
        $this->assertStringContainsString('IN (6)', end($gci->consultas));
    }

    public function test_sin_jornadas_devuelve_ceros(): void
    {
        $gci = new FakeGci(['DISTINCT C.CITJORNADA' => []]);
        $cap = (new CapacidadService($gci, new Calendario([])))->capacidadAgenda([408], '2027-02');

        $this->assertSame(['jornadas' => 0, 'aperturados' => 0, 'bloqueados' => 0, 'ocupados' => 0, 'disponibles' => 0], $cap);
    }
}
