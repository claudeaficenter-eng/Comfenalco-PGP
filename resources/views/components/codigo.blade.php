@props(['lenguaje' => 'sql', 'codigo'])
{{-- Bloque de código. Uso: <x-codigo lenguaje="php" :codigo="$texto" /> --}}
<div class="rounded-md border border-outline-variant bg-surface overflow-hidden">
  <div class="px-3 py-1 bg-surface-container-low border-b border-outline-variant font-mono text-mono-sm text-on-surface-variant uppercase">{{ $lenguaje }}</div>
  <pre class="p-3 overflow-x-auto font-mono text-mono-sm text-on-surface leading-relaxed"><code>{{ trim($codigo) }}</code></pre>
</div>
