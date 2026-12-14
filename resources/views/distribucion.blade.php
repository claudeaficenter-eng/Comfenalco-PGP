{{-- Distribución diaria (portado de dashboard-pgp/public/distribucion.php). Filas calculadas en DistribucionController::tabla(). --}}
@extends('layouts.app', ['activo' => 'distribucion'])
@section('titulo', 'Distribución diaria')

@section('contenido')
@if ($error)
  <x-panel-error :mensaje="$error" />
@else
@php
  $thB = 'px-3 py-2 font-label text-label-md text-on-surface-variant bg-surface-container-low';
  $th  = $thB . ' text-right';
  $thL = $thB . ' text-left';
  $td  = 'px-3 py-1.5 text-right tabular-nums';
@endphp

<section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-6">
  <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
    <div>
      <h2 class="font-headline text-headline-md flex items-center gap-2"><span class="text-primary"><x-icono n="table" /></span>{{ $f->cups . ' · ' . $f->nombre }} · {{ nombreMes($f->mes) }}</h2>
      <p class="font-body text-body-sm text-on-surface-variant mt-1">
        Cupo diario = {{ n0($f->cupo) }} ÷ {{ $diasHabiles }} días hábiles = <strong>{{ n0(round($cupoDiario)) }}</strong>.
        La diferencia compara las citas sin canceladas con el cupo diario. Los días no hábiles salen en gris.
      </p>
    </div>
    <div class="flex items-center gap-4 font-label text-label-md text-on-surface-variant">
      <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-error"></span>Sobre el cupo</span>
      <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-warning"></span>Por debajo</span>
    </div>
  </div>

  <div class="overflow-x-auto">
    <table class="w-full font-body text-body-md border-collapse">
      <thead>
        <tr>
          <th class="{{ $thL }} rounded-l">Fecha</th>
          <th class="{{ $thL }}">Día</th>
          @foreach ($estados as $nom)<th class="{{ $th }}">{{ $nom }}</th>@endforeach
          <th class="{{ $th }}">Total</th>
          <th class="{{ $th }}">Sin canceladas</th>
          <th class="{{ $th }}">Cupo diario</th>
          <th class="{{ $th }} rounded-r">Diferencia</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-outline-variant">
        @foreach ($filas as $r)
        <tr class="{{ $r['esHabil'] ? '' : 'bg-surface-container-low text-on-surface-variant' }}">
          <td class="px-3 py-1.5 tabular-nums">{{ $r['dm'] }}</td>
          <td class="px-3 py-1.5">{{ $r['dia'] }}</td>
          @foreach (array_keys($estados) as $k)<td class="{{ $td }}">{{ n0($r['estados'][$k] ?? 0) }}</td>@endforeach
          <td class="{{ $td }}">{{ n0($r['total']) }}</td>
          <td class="{{ $td }} font-semibold">{{ n0($r['sc']) }}</td>
          <td class="{{ $td }}">{{ $r['esHabil'] ? n0(round($cupoDiario)) : '' }}</td>
          <td class="{{ $td }} font-semibold {{ $r['dif'] === null ? '' : ($r['dif'] > 0 ? 'text-error' : 'text-on-warning-container') }}">
            {{ $r['dif'] === null ? '' : ($r['dif'] > 0 ? '+' : '') . n0(round($r['dif'])) }}
          </td>
        </tr>
        @endforeach
      </tbody>
      <tfoot>
        <tr class="border-t-2 border-on-surface font-semibold">
          <td class="px-3 py-2" colspan="2">Total</td>
          @foreach (array_keys($estados) as $k)<td class="{{ $td }}">{{ n0($tot[$k]) }}</td>@endforeach
          <td class="{{ $td }}">{{ n0($totalMes) }}</td>
          <td class="{{ $td }}">{{ n0($validasMes) }}</td>
          <td class="{{ $td }}">{{ n0($f->cupo) }}</td>
          <td class="{{ $td }} {{ $validasMes > $f->cupo ? 'text-error' : 'text-on-warning-container' }}">{{ ($validasMes > $f->cupo ? '+' : '') . n0($validasMes - $f->cupo) }}</td>
        </tr>
      </tfoot>
    </table>
  </div>
</section>

<section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-6">
  <h2 class="font-headline text-headline-md flex items-center gap-2"><span class="text-primary"><x-icono n="clock" /></span>Por jornada</h2>
  <p class="font-body text-body-sm text-on-surface-variant mt-1 mb-4">Las jornadas ARL con entidad Comfenalco EPS están marcadas: falta definir si cuentan contra el PGP.</p>
  <table class="w-full font-body text-body-md border-collapse">
    <thead>
      <tr>
        <th class="{{ $thL }} rounded-l">Jornada</th>
        <th class="{{ $th }}">Total</th>
        <th class="{{ $th }}">Canceladas</th>
        <th class="{{ $th }}">Sin canceladas</th>
        <th class="{{ $th }} rounded-r">Atendidas</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-outline-variant">
      @foreach ($porJornada as $jor => $v)
      <tr>
        <td class="px-3 py-1.5">{{ $jor }}
          @if (preg_match('/\bARL\b/i', $jor))<span class="ml-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-warning-container text-on-warning-container font-label text-label-sm"><x-icono n="triangle-alert" c="w-3 h-3" />ARL</span>@endif
        </td>
        <td class="{{ $td }}">{{ n0($v['total']) }}</td>
        <td class="{{ $td }}">{{ n0($v['canc']) }}</td>
        <td class="{{ $td }} font-semibold">{{ n0($v['total'] - $v['canc']) }}</td>
        <td class="{{ $td }}">{{ n0($v['aten']) }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>
</section>
@endif
@endsection
