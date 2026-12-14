<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\TestCase;

class TrankiTest extends TestCase
{
    public function test_conserva_el_desglose_y_el_semaforo_si_vence_la_sesion(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 9)->setTime(15, 0));
        $ruta = storage_path('framework/'.Str::uuid().'.json');
        config(['tranki.resumen' => $ruta]);
        file_put_contents($ruta, json_encode([
            'resumen' => [
                'fecha' => '2026-12-09T12:00:00Z',
                'alcance' => 'Listado de prueba',
                'total' => 3,
                'estados' => [['nombre' => 'Creado', 'total' => 3]],
                'detalle' => array_map(fn ($fecha) => ['estado' => 'Creado', 'tipo' => 'Reclamo', 'fecha' => $fecha],
                    ['2026-12-08 10:00', '2026-12-06 10:00', '2026-12-05 10:00']),
            ],
            'intento' => ['resultado' => 'sesion', 'fecha' => '2026-12-09T13:00:00Z'],
        ]));

        try {
            $this->get('/tranki')->assertOk()->assertSee('TRANKI requiere iniciar sesión de nuevo')
                ->assertSee('Por tipo de PQRS')
                ->assertSeeInOrder(['Rojo · 4 días o más', 'Naranja · 2 a 3 días', 'Verde · 0 a 1 día'])
                ->assertDontSee('Datos de GCI');
        } finally {
            unlink($ruta);
        }
    }

    public function test_actualizar_solicita_la_tarea_de_windows(): void
    {
        Process::fake();

        $this->post('/tranki/actualizar')->assertStatus(303)
            ->assertRedirect(route('tranki', ['actualizacion' => 1]));

        Process::assertRan(fn ($proceso) => $proceso->command === ['schtasks.exe', '/Run', '/TN', 'AFICENTER - TRANKI PQRS']);
    }
}
