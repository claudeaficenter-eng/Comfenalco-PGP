@props(['titulo', 'formula', 'donde' => null])
{{-- Callout de fórmula: la fórmula en monoespaciado, una explicación (slot) y dónde está en el código. --}}
<x-callout tipo="formula" :titulo="$titulo">
  <div class="font-mono text-mono-sm bg-surface rounded-sm border border-outline-variant px-3 py-2 text-on-surface whitespace-pre-line">{{ $formula }}</div>
  @if (trim($slot) !== '')<p>{{ $slot }}</p>@endif
  @if ($donde)
    <p class="font-body text-body-sm text-on-surface-variant flex items-center gap-1.5 flex-wrap"><x-icono n="file-text" c="w-3.5 h-3.5" />{{ $donde }}</p>
  @endif
</x-callout>
