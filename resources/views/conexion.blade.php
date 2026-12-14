@extends('layouts.app', ['activo' => 'conexion'])
@section('titulo', 'Conexión GCI')

@section('contenido')
<section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-6 flex flex-col gap-3 max-w-3xl">
  <h2 class="font-headline text-headline-md flex items-center gap-2"><span class="text-primary"><x-icono n="database" /></span>Prueba de conexión a GCI</h2>
  <ul class="flex flex-col divide-y divide-outline-variant">
    @foreach ($pruebas as [$ok, $titulo, $detalle])
      <li class="py-2.5 flex items-start gap-3">
        <span class="{{ $ok ? 'text-success' : 'text-error' }}"><x-icono :n="$ok ? 'circle-check' : 'circle-x'" /></span>
        <div>
          <p class="font-label text-label-lg text-on-surface">{{ $titulo }}</p>
          <p class="font-body text-body-sm text-on-surface-variant">{{ $detalle }}</p>
        </div>
      </li>
    @endforeach
  </ul>
  <p class="font-body text-body-sm text-on-surface-variant">PHP {{ $php }} · Laravel {{ app()->version() }}</p>
</section>
@endsection
