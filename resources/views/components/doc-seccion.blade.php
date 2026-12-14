@props(['id', 'icono', 'titulo', 'sub' => ''])
{{-- Título de sección de la documentación, con ancla para el índice. --}}
<div id="{{ $id }}" class="scroll-mt-4 flex flex-col gap-1 pt-2">
  <h2 class="font-headline text-headline-lg text-on-surface flex items-center gap-2"><span class="text-primary"><x-icono :n="$icono" c="w-6 h-6" /></span>{{ $titulo }}</h2>
  @if ($sub)<p class="font-body text-body-md text-on-surface-variant">{{ $sub }}</p>@endif
</div>
