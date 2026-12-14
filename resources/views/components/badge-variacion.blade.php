@props(['v' => null, 'subirEsBueno' => true, 'unidad' => '%'])
{{-- Insignia de variación vs mes anterior. $subirEsBueno define si subir es verde o rojo. --}}
@if ($v === null)
  <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-surface-container text-on-surface-variant font-label text-label-md">sin dato previo</span>
@else
  @php
    $sube  = $v >= 0;
    $bueno = $sube === $subirEsBueno;
    $cls   = abs($v) < 0.05 ? 'bg-surface-container text-on-surface-variant'
           : ($bueno ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container');
    $ico   = abs($v) < 0.05 ? 'minus' : ($sube ? 'trending-up' : 'trending-down');
  @endphp
  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full {{ $cls }} font-label text-label-md tabular-nums">{!! \App\Support\Icono::svg($ico, 'w-3.5 h-3.5') !!}{{ ($sube ? '+' : '') . number_format($v, 1, ',', '.') . $unidad }}</span>
@endif
