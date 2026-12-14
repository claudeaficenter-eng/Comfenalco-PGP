<?php

namespace Tests\Unit;

use App\Services\Pgp\Calendario;
use PHPUnit\Framework\TestCase;

class CalendarioTest extends TestCase
{
    private Calendario $cal;

    protected function setUp(): void
    {
        $this->cal = new Calendario(['2026-12-08', '2026-12-25', '2027-01-01']);
    }

    public function test_dias_habiles_excluye_fines_de_semana_y_festivos(): void
    {
        $dias = $this->cal->diasHabiles('2026-12');

        // Diciembre 2026: 23 días de lunes a viernes, menos el 8 y el 25
        $this->assertCount(21, $dias);
        $this->assertSame('2026-12-01', $dias[0]);
        $this->assertSame('2026-12-31', end($dias));
        $this->assertNotContains('2026-12-08', $dias);
        $this->assertNotContains('2026-12-25', $dias);
        $this->assertNotContains('2026-12-05', $dias);   // sábado
        $this->assertNotContains('2026-12-06', $dias);   // domingo
    }

    public function test_rango_mes_para_sql_es_de_timestamp_con_fin_exclusivo(): void
    {
        $r = $this->cal->rangoMes('2026-12');

        $this->assertSame('2026-12-01 00:00:00', $r['iniSql']);
        $this->assertSame('2027-01-01 00:00:00', $r['finSql']);
    }

    public function test_mes_anterior_cruza_el_anio(): void
    {
        $this->assertSame('2026-12', $this->cal->mesAnterior('2027-01'));
        $this->assertSame('2026-02', $this->cal->mesAnterior('2026-03'));
    }

    public function test_es_festivo(): void
    {
        $this->assertTrue($this->cal->esFestivo('2027-01-01'));
        $this->assertFalse($this->cal->esFestivo('2027-01-02'));
    }
}
