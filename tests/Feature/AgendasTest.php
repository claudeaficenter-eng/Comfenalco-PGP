<?php

namespace Tests\Feature;

use App\Services\Pgp\ClasificadorAgenda;
use Carbon\CarbonImmutable;
use PDOException;
use Tests\FakeGci;
use Tests\TestCase;

class AgendasTest extends TestCase
{
    public function test_piloto_muestra_la_nota_tecnica_y_separa_ocupacion_de_estados(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-02-06 09:00', 'America/Bogota'));
        $norte = $this->cupo(1, 'CAP FISIOTERAPIA - NORTE', '08:00');
        $norteLibre = $this->cupo(1, 'CAP FISIOTERAPIA - NORTE', '09:20');
        $norteComfenalco = $this->cupo(1, 'CAP FISIOTERAPIA - NORTE', '09:40');
        $norteOtraEntidad = $this->cupo(1, 'CAP FISIOTERAPIA - NORTE', '10:00');
        $sur = $this->cupo(2, 'ARL FISIOTERAPIA - SUR', '10:00');
        $sinClasificar = $this->cupo(3, 'CAP SERVICIO PENDIENTE', '12:00');
        $gci = $this->usarGci($this->gci(
            [$norte, $norte, $norteLibre, $norteComfenalco, $norteOtraEntidad, $sinClasificar], [$norte],
            [
                $norte + ['ES_COMFENALCO' => 1],
                $norteComfenalco + ['ES_COMFENALCO' => 1],
                $norteComfenalco + ['ES_COMFENALCO' => 0],
                $norteOtraEntidad + ['ES_COMFENALCO' => 0],
            ],
            [
                $norte + ['CODID' => 408, 'ESTADO' => 0, 'N' => 2],
                $norteLibre + ['CODID' => 408, 'ESTADO' => 0, 'N' => 1],
                $norte + ['CODID' => 408, 'ESTADO' => 1, 'N' => 3],
                $norte + ['CODID' => 408, 'ESTADO' => 2, 'N' => 4],
                $norte + ['CODID' => 408, 'ESTADO' => 3, 'N' => 1],
                $sur + ['CODID' => 408, 'ESTADO' => 2, 'N' => 1],
            ],
        ));

        $respuesta = $this->get('/agendas')->assertOk()
            ->assertSee('Febrero 2027')->assertSee('Referencia provisional')->assertSee('Agosto 2026')
            ->assertSee('7.062')->assertSee('Faltan 7.060')->assertSee('Desactivado · pendiente de validación')
            ->assertDontSee('8.509')->assertDontSee('Faltan 8.507')
            ->assertSee('Faltan cupos')->assertSee('ARL FISIOTERAPIA - SUR')
            ->assertSee('CAP SERVICIO PENDIENTE')->assertSee('2 de las asignadas ya pasaron');

        $this->assertSame([
            'abiertos' => 4, 'bloqueados' => 1, 'ocupados' => 1, 'ocupadosOtras' => 1, 'libres' => 1,
        ], $respuesta->viewData('datos')['totales']);
        $this->assertStringContainsString("STARTING WITH 'CAP'", $gci->consultas[0]);
        $this->assertStringNotContainsString("STARTING WITH 'ARL'", $gci->consultas[0]);
        $turnos = array_values($respuesta->viewData('detalle'));
        $this->assertSame([0 => 3, 1 => 3, 2 => 4, 3 => 1], $turnos[0]['estados']);
        $this->assertSame(2, $turnos[0]['asignadasPasadas']);
        $this->assertSame([2 => 1], $turnos[1]['estados']);
        $this->assertSame(0, $turnos[1]['abiertos']);

        $filtrado = $this->get('/agendas?sede=sur')->assertOk()->assertSee('Faltan 7.060');
        $this->assertCount(1, $filtrado->viewData('detalle'));
        $this->assertSame('sur', array_values($filtrado->viewData('detalle'))[0]['sede']);
        $this->assertSame($respuesta->viewData('datos')['totales'], $filtrado->viewData('datos')['totales']);
    }

    public function test_capacidad_compartida_se_suma_una_vez_y_respeta_las_convenciones(): void
    {
        $grupal = $this->cupo(4, 'CAP T.L GRUPAL - SUR', '08:00');
        $individual = $this->cupo(5, 'CAP T.L INDIVIDUAL- SUR', '08:00');
        $this->partialMock(ClasificadorAgenda::class)->shouldReceive('cargar')->once()->andReturn([
            'TLINDIVIDUALSURPROFESIONALDEPRUEBA' => [
                'T LENGUAJE NEURO|sur' => ['servicio' => 'T LENGUAJE NEURO', 'sede' => 'sur'],
            ],
        ]);
        $this->usarGci($this->gci([$grupal, $individual], citas: [
            $grupal + ['CODID' => 814, 'ESTADO' => 0, 'N' => 1],
            $grupal + ['CODID' => 813, 'ESTADO' => 2, 'N' => 2],
        ]));

        $integral = $this->get('/agendas?cups=937001')->assertOk()->assertSee('Capacidad compartida')->assertSee('1.020');
        $neuro = $this->get('/agendas?cups=937401')->assertOk()->assertSee('Capacidad compartida')->assertSee('1.020');
        $this->assertSame($integral->viewData('datos'), $neuro->viewData('datos'));
        $this->assertSame(2, $integral->viewData('datos')['totales']['abiertos']);
        $this->assertSame([0 => 1, 2 => 2], $integral->viewData('detalle')[0]['estados']);
        $this->assertSame(1, $integral->viewData('mes')['capacidad'][937401]['2027-02-06|sur|5']['abiertos']);
    }

    public function test_distingue_sin_agenda_de_datos_no_disponibles(): void
    {
        $this->usarGci($this->gci([]));
        $this->get('/agendas')->assertOk()->assertSee('Sin agenda')->assertDontSee('Datos no disponibles');

        $this->usarGci(new FakeGci(['CIT_HORARIOSDET' => new PDOException('GCI no disponible')]));
        $this->get('/agendas?mes=2027-03')->assertOk()->assertSee('Datos no disponibles')->assertDontSee('Sin agenda');
    }

    public function test_la_alerta_meta_cubierta_y_la_brecha_excedente_se_muestran(): void
    {
        config(['pgp.cups.931001.cupo' => 2]);
        $this->usarGci($this->gci([
            $this->cupo(1, 'CAP FISIOTERAPIA - NORTE', '08:00'),
            $this->cupo(1, 'CAP FISIOTERAPIA - NORTE', '08:20'),
        ]));
        $this->get('/agendas')->assertOk()->assertSee('Meta cubierta')->assertSee('Meta exacta');

        config(['pgp.cups.931001.cupo' => 1]);
        $this->get('/agendas')->assertOk()->assertSee('1 por encima');
    }

    private function cupo(int $id, string $jornada, string $hora): array
    {
        return [
            'J' => $id, 'E' => 10, 'F' => '2027-02-06 00:00:00', 'H' => $hora,
            'JORNADA' => $jornada, 'ESPECIALISTA' => 'Profesional de prueba',
        ];
    }

    private function gci(array $abiertos, array $bloqueados = [], array $ocupados = [], array $citas = []): FakeGci
    {
        return new FakeGci([
            'CIT_HORARIOSDET' => $abiertos,
            'CIT_BLOQUEOHORA' => $bloqueados,
            'SELECT DISTINCT C.CITJORNADA' => $ocupados,
            'COUNT(*) AS N' => $citas,
        ]);
    }
}
