@props(['datos', 'unidad' => 'casos'])
{{-- Barras horizontales de una serie. $datos: [etiqueta => cantidad]. El % es sobre la suma de $datos. --}}
@php
    $suma = array_sum($datos);
    $maximo = max($datos ?: [0]);
@endphp
@if ($suma === 0)
  <p class="text-sm text-gray-600">Sin datos en el periodo.</p>
@else
  <ul class="flex flex-col gap-3">
    @foreach ($datos as $etiqueta => $valor)
      <li title="{{ $etiqueta }}: {{ n0($valor) }} {{ $unidad }} ({{ p1(pct($valor, $suma)) }})">
        <div class="flex items-baseline justify-between gap-3 text-sm">
          <span class="truncate text-gray-700">{{ $etiqueta }}</span>
          <span class="shrink-0 tabular-nums text-gray-900"><span class="font-semibold">{{ n0($valor) }}</span> <span class="text-gray-500">· {{ p1(pct($valor, $suma)) }}</span></span>
        </div>
        <div class="mt-1.5 h-2 rounded-full bg-gray-100">
          <div class="h-2 rounded-full bg-[#4f65ff]" style="width: {{ $maximo ? max(1, round($valor * 100 / $maximo, 1)) : 0 }}%"></div>
        </div>
      </li>
    @endforeach
  </ul>
@endif
