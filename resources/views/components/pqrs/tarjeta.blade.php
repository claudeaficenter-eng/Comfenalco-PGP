@props(['titulo', 'valor', 'icono' => 'clipboard-list', 'nota' => null, 'resalta' => false])
{{-- Tarjeta de indicador: título, ícono arriba a la derecha, número grande y una nota. --}}
<div {{ $attributes->class(['rounded-2xl border p-5', 'border-red-700 bg-red-600 text-white shadow-md' => $resalta, 'border-gray-200 bg-white' => ! $resalta]) }}>
  <div class="flex items-start justify-between gap-3">
    <p @class(['text-sm', 'font-semibold text-white' => $resalta, 'text-gray-600' => ! $resalta])>{{ $titulo }}</p>
    <span @class(['text-white' => $resalta, 'text-[#4f65ff]' => ! $resalta])><x-icono :n="$icono" c="h-6 w-6" /></span>
  </div>
  <p @class(['mt-2 font-bold tabular-nums', 'text-5xl text-white' => $resalta, 'text-3xl text-gray-900' => ! $resalta])>{{ $valor }}</p>
  @if ($nota)
    <p @class(['mt-3 text-xs', 'text-red-50' => $resalta, 'text-gray-600' => ! $resalta])>{{ $nota }}</p>
  @endif
</div>
