@props(['n', 'tono' => 'bg-surface-container text-primary'])
{{-- Ícono dentro de un círculo de color (tarjetas de indicadores). --}}
<span class="w-9 h-9 rounded-full {{ $tono }} flex items-center justify-center shrink-0">{!! \App\Support\Icono::svg($n, 'w-5 h-5') !!}</span>
