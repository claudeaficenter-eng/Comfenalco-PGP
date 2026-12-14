@extends('layouts.app', ['activo' => 'informe-anual'])
@section('titulo', 'Informe anual de citas · 2026')
@section('estado-datos')
<p class="text-sm text-slate-600">Fuente: Comfenalco_mes_2026.csv · Consolidado mensual por CUPS de Comfenalco</p>
@endsection
@section('contenido')
@php
  $indicadores = ['TOTAL_CITAS' => 'Citas registradas', 'CITAS_SIN_CANCELAR' => 'Sin cancelar', 'ATENDIDAS' => 'Atendidas'];
  $catalogo = config('pgp.cups');
@endphp
<section class="grid gap-3 sm:grid-cols-3">
  @foreach ($indicadores as $campo => $nombre)
    <article class="rounded-xl border border-slate-200 bg-white p-4">
      <h2 class="text-sm text-slate-600">{{ $nombre }}</h2>
      <strong class="text-3xl">{{ n0(array_sum(array_column($meses, $campo))) }}</strong>
    </article>
  @endforeach
</section>
@foreach (['Evolución mensual' => $meses, 'Actividad por CUPS' => $servicios] as $titulo => $filas)
  @php $maximo = max(1, max(array_column($filas, 'ATENDIDAS'))); @endphp
  <section class="min-w-0 rounded-xl border border-slate-200 bg-white p-4">
    <h2 class="font-bold">{{ $titulo }}</h2>
    <div class="mt-3 overflow-x-auto">
      <table class="w-full text-sm">
        <thead><tr><th class="p-2 text-left">{{ $loop->first ? 'Mes' : 'CUPS' }}</th>
          @foreach ($indicadores as $nombre)<th class="p-2 text-right">{{ $nombre }}</th>@endforeach
          <th class="p-2 text-left">Volumen atendido</th>
        </tr></thead>
        <tbody>
        @foreach ($filas as $clave => $valores)
          <tr class="border-t">
            <th class="p-2 text-left" scope="row">{{ $loop->parent->first ? nombreMes(sprintf('2026-%02d', $clave)) : trim($clave . ' ' . ($catalogo[$clave]['nombre'] ?? '')) }}</th>
            @foreach ($indicadores as $campo => $nombre)<td class="p-2 text-right tabular-nums">{{ n0($valores[$campo]) }}</td>@endforeach
            <td class="p-2"><div aria-hidden="true" class="h-2 rounded-full bg-slate-100" style="min-width:6rem"><div class="h-2 rounded-full bg-blue-600" style="width:{{ 100 * $valores['ATENDIDAS'] / $maximo }}%"></div></div></td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  </section>
@endforeach
@endsection
