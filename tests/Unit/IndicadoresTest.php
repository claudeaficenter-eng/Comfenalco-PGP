<?php

namespace Tests\Unit;

use App\Services\Pgp\Indicadores;
use PHPUnit\Framework\TestCase;

class IndicadoresTest extends TestCase
{
    /** Agosto 2026, CUPS 931001 (números reales verificados contra GCI). */
    private function agosto(): array
    {
        return ['total' => 7357, 'canceladas' => 3844, 'sinCanc' => 3513, 'atendidas' => 2633, 'incumplidas' => 8, 'pacientes' => 1200, 'ejecutadas' => 2633];
    }

    private function vacio(): array
    {
        return ['total' => 0, 'canceladas' => 0, 'sinCanc' => 0, 'atendidas' => 0, 'incumplidas' => 0, 'pacientes' => 0, 'ejecutadas' => 0];
    }

    private function cap(int $ap = 0, int $bl = 0, int $oc = 0): array
    {
        return ['jornadas' => 1, 'aperturados' => $ap, 'bloqueados' => $bl, 'ocupados' => $oc, 'disponibles' => max(0, $ap - $bl - $oc)];
    }

    public function test_formulas_del_resumen_con_agosto_2026(): void
    {
        $habiles = array_map(fn ($d) => sprintf('2026-08-%02d', $d), [3, 4, 5, 6, 7]);
        $i = Indicadores::resumen(7062, null, $this->agosto(), $this->vacio(), [], $this->cap(), $habiles, '2026-12-03');

        $this->assertSame(3549, $i['disponibles']);                       // 7.062 − 3.513 − 0
        $this->assertEqualsWithDelta(37.284, $i['ejec'], 0.001);          // 2.633 atendidas ÷ 7.062
        $this->assertEqualsWithDelta(52.250, $i['canc'], 0.001);          // 3.844 ÷ 7.357
        $this->assertEqualsWithDelta(0.3029, $i['inas'], 0.0001);         // 8 ÷ (2.633 + 8)
        $this->assertEqualsWithDelta(2.9275, $i['ses'], 0.0001);          // 3.513 ÷ 1.200
        $this->assertEqualsWithDelta(1412.4, $i['cupoDiario'], 0.01);     // 7.062 ÷ 5
        $this->assertNull($i['difEjec'], 'sin mes anterior no hay diferencia de ejecución base');
    }

    public function test_prioritarios_se_descuentan_y_el_exceso_sale_negativo(): void
    {
        $i = Indicadores::resumen(3000, 100, $this->agosto(), $this->vacio(), [], $this->cap(), [], '2026-12-03');

        $this->assertSame(3000 - 3513 - 100, $i['disponibles']);
    }

    public function test_sin_datos_no_divide_por_cero(): void
    {
        $i = Indicadores::resumen(0, null, $this->vacio(), $this->vacio(), [], $this->cap(), [], '2026-12-03');

        $this->assertNull($i['ejec']);
        $this->assertNull($i['inas']);
        $this->assertNull($i['canc']);
        $this->assertNull($i['ses']);
        $this->assertSame(0, $i['diasHabiles']);
        $this->assertSame(0, $i['ocupPct']);
    }

    public function test_colores_de_la_grafica_segun_cupo_diario(): void
    {
        // Cupo diario = 300 ÷ 3 = 100
        $habiles = ['2026-08-03', '2026-08-04', '2026-08-05'];
        $porDia = [
            '2026-08-03' => [0 => 101],          // > 100%  → rojo
            '2026-08-04' => [0 => 90, 1 => 30],  // 90 válidas = 90% → naranja (canceladas no cuentan)
            '2026-08-05' => [2 => 89],           // 89%     → ámbar
            '2026-08-08' => [0 => 7],            // sábado  → fuera de días hábiles
        ];
        $i = Indicadores::resumen(300, null, $this->vacio(), $this->vacio(), $porDia, $this->cap(), $habiles, '2026-08-04');
        $cols = $i['grafica']['columnas'];

        $this->assertSame(['bg-error', 'bg-accent', 'bg-warning'], array_column($cols, 'color'));
        $this->assertSame([101, 90, 89], array_column($cols, 'valor'));
        $this->assertSame([false, false, true], array_column($cols, 'futuro'));
        $this->assertSame(7, $i['grafica']['fueraHabil']);
        $this->assertEqualsWithDelta(50.0, $i['grafica']['leftHoy'], 0.001);   // hoy es la 2.ª de 3 columnas
    }

    public function test_ocupacion_de_capacidad(): void
    {
        $i = Indicadores::resumen(100, null, $this->vacio(), $this->vacio(), [], $this->cap(200, 50, 100), [], '2026-12-03');

        $this->assertEqualsWithDelta(75.0, $i['ocupPct'], 0.001);   // (100 + 50) ÷ 200
        $this->assertEqualsWithDelta(50.0, $i['wOcup'], 0.001);
        $this->assertEqualsWithDelta(25.0, $i['wBloq'], 0.001);
    }
}
