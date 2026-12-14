@props(['tipo' => 'nota', 'titulo' => null, 'plegable' => null])
{{--
  Callout al estilo Obsidian.
  plegable: null = siempre abierto · true = plegable abierto · false = plegable cerrado.
  Las clases van completas para que Tailwind las incluya.
--}}
@php
  $tipos = [
      'nota'     => ['pencil',         'Nota',      'border-info bg-info-container',             'text-on-info-container'],
      'info'     => ['info',           'Info',      'border-info bg-info-container',             'text-on-info-container'],
      'resumen'  => ['clipboard-list', 'Resumen',   'border-primary bg-surface-container-low',   'text-primary'],
      'consejo'  => ['lightbulb',      'Consejo',   'border-success bg-success-container',       'text-on-success-container'],
      'formula'  => ['calculator',     'Fórmula',   'border-accent bg-accent-container',         'text-on-accent-container'],
      'consulta' => ['code',           'Consulta',  'border-example bg-example-container',       'text-on-example-container'],
      'atencion' => ['triangle-alert', 'Atención',  'border-warning bg-warning-container',       'text-on-warning-container'],
      'peligro'  => ['octagon-alert',  'Peligro',   'border-error bg-error-container',           'text-on-error-container'],
      'pregunta' => ['circle-help',    'Pendiente', 'border-warning bg-warning-container',       'text-on-warning-container'],
      'hallazgo' => ['bug',            'Hallazgo',  'border-error bg-error-container',           'text-on-error-container'],
  ];
  [$ico, $porDefecto, $caja, $texto] = $tipos[$tipo];
  $titulo ??= $porDefecto;
@endphp
@if ($plegable === null)
  <div class="border-l-4 {{ $caja }} rounded-r-md px-4 py-3">
    <span class="inline-flex items-center gap-2 font-label text-label-lg font-semibold {{ $texto }}"><x-icono :n="$ico" c="w-4 h-4" />{{ $titulo }}</span>
    <div class="mt-2 font-body text-body-md text-on-surface flex flex-col gap-2 [&_a]:text-primary [&_a]:underline">{{ $slot }}</div>
  </div>
@else
  <details class="group border-l-4 {{ $caja }} rounded-r-md px-4 py-3" @if ($plegable) open @endif>
    <summary class="cursor-pointer list-none flex items-center justify-between gap-2 [&::-webkit-details-marker]:hidden">
      <span class="inline-flex items-center gap-2 font-label text-label-lg font-semibold {{ $texto }}"><x-icono :n="$ico" c="w-4 h-4" />{{ $titulo }}</span>
      <span class="{{ $texto }} transition-transform duration-state-change group-open:rotate-90"><x-icono n="chevron-right" c="w-4 h-4" /></span>
    </summary>
    <div class="mt-2 font-body text-body-md text-on-surface flex flex-col gap-2 [&_a]:text-primary [&_a]:underline">{{ $slot }}</div>
  </details>
@endif
