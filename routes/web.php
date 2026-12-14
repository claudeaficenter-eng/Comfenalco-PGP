<?php

use App\Http\Controllers\AgendasController;
use App\Http\Controllers\ConexionController;
use App\Http\Controllers\ContencionController;
use App\Http\Controllers\DistribucionController;
use App\Http\Controllers\DocumentacionController;
use App\Http\Controllers\ExportarController;
use App\Http\Controllers\ResumenController;
use App\Http\Controllers\TrankiController;
use Illuminate\Support\Facades\Route;

// Todas las páginas aceptan ?mes=AAAA-MM&cups=931001 (y ?actualizar=1 para ignorar la caché).
Route::get('/', ResumenController::class)->name('resumen');
Route::get('/nota-tecnica', function () {
    $filas = json_decode(file_get_contents(resource_path('nota-tecnica-2026-08.json')), true, flags: JSON_THROW_ON_ERROR);

    return view('nota-tecnica', compact('filas'));
})->name('nota-tecnica');
Route::get('/informe-anual', function () {
    $archivo = new SplFileObject(resource_path('Comfenalco_mes_2026.csv'));
    $campos = $archivo->fgetcsv(';');
    $meses = $servicios = [];
    while (!$archivo->eof()) {
        $fila = $archivo->fgetcsv(';');
        if ($fila === false || $fila === [null]) {
            continue;
        }
        $dato = array_combine($campos, $fila);
        $mes = (int) $dato['MES'];
        $cups = $dato['CUPS_COMFENALCO'];
        foreach (['TOTAL_CITAS', 'CITAS_SIN_CANCELAR', 'ATENDIDAS'] as $campo) {
            $meses[$mes][$campo] = ($meses[$mes][$campo] ?? 0) + (int) $dato[$campo];
            $servicios[$cups][$campo] = ($servicios[$cups][$campo] ?? 0) + (int) $dato[$campo];
        }
    }
    ksort($meses);
    uasort($servicios, fn ($a, $b) => $b['ATENDIDAS'] <=> $a['ATENDIDAS']);

    return view('informe-anual', compact('meses', 'servicios'));
})->name('informe-anual');
Route::get('/agendas', AgendasController::class)->name('agendas');
Route::get('/distribucion', DistribucionController::class)->name('distribucion');
Route::get('/exportar', ExportarController::class)->name('exportar');
Route::get('/documentacion', DocumentacionController::class)->name('documentacion');
Route::get('/conexion', ConexionController::class)->name('conexion');
Route::get('/tranki', [TrankiController::class, 'index'])->name('tranki');
Route::get('/contencion', ContencionController::class)->name('contencion');
Route::post('/tranki/actualizar', [TrankiController::class, 'actualizar'])
    ->middleware('throttle:2,1')->name('tranki.actualizar');
