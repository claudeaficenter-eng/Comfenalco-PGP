@extends('layouts.app')
@section('titulo', 'PQRS · TRANKI')
@section('estado-datos')
  <p class="text-sm text-gray-600">EPS de la Gente</p>
@endsection
@section('contenido')
  <section class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
      <div>
        <h2 class="font-semibold text-gray-900">{{ match ($resultado) {
          'ok' => 'Última sincronización completada',
          'sesion' => 'TRANKI requiere iniciar sesión de nuevo',
          'error' => 'La última sincronización no se completó',
          'configuracion' => 'El conector está pendiente de configuración',
          default => 'Pendiente de la primera carga',
        } }}</h2>
        @if ($hora)
          <p class="mt-1 text-sm text-gray-600">Última carga exitosa el
            <time datetime="{{ $hora->toIso8601String() }}">{{ $hora->format('d/m/Y H:i') }}</time> (Colombia)
          </p>
        @endif
        @if ($horaIntento && $resultado !== 'ok')
          <p class="mt-1 text-sm text-gray-600">Último intento el
            <time datetime="{{ $horaIntento->toIso8601String() }}">{{ $horaIntento->format('d/m/Y H:i') }}</time> (Colombia)
          </p>
        @endif
        @if ($resultado === 'sesion')
          <p class="mt-1 text-sm text-gray-600">El operador debe renovar el acceso con el código del correo.</p>
        @endif
      </div>
      <form method="post" action="{{ route('tranki.actualizar') }}">
        @csrf
        <button type="submit" @disabled($enCurso) class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">
          <x-icono n="refresh-cw" c="w-4 h-4" /> Actualizar desde TRANKI
        </button>
      </form>
    </div>
    @if ($seguimiento)
      <p role="status" class="mt-3 text-sm text-gray-700">{{ $seguimiento }}</p>
    @endif
  </section>

  @if ($resumen !== null)
    <section>
      <h2 class="font-semibold text-gray-900">Por estado</h2>
      <p class="mb-3 text-sm text-gray-600">{{ $resumen['alcance'] }}</p>
      <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-tailadmin.metric-card title="Total de PQRS" :value="n0($resumen['total'])" />
        @foreach ($resumen['estados'] as $estado)
          <x-tailadmin.metric-card :title="$estado['nombre']" :value="n0($estado['total'])" icon="list-checks" />
        @endforeach
      </div>
    </section>

    @if ($indicadores)
      @php
        $d1 = fn ($n) => $n === null ? '—' : number_format($n, 1, ',', '.');
        $diario = $indicadores['agrupado'] === 'dia';
        $serie = array_map(fn ($p) => [
            'etiqueta' => etiquetaDia($p['inicio']),
            'valor' => $p['valor'],
            'detalle' => ($diario ? etiquetaDia($p['inicio']) : 'Semana del ' . etiquetaDia($p['inicio'])) . ': ' . n0($p['valor']) . ' PQRS',
        ], $indicadores['serie']);
      @endphp
      <section class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6">
        <h2 class="font-semibold text-gray-900">Indicadores</h2>
        <p class="text-sm text-gray-600">PQRS del listado actual por fecha de creación, del {{ $indicadores['desde']->format('d/m/Y') }} al {{ $indicadores['hasta']->format('d/m/Y') }} ({{ n0($indicadores['dias']) }} días)</p>
        <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
          <x-pqrs.tarjeta titulo="PQRS en el listado" :valor="n0($indicadores['total'])" icono="clipboard-list" nota="Con fecha de creación válida" />
          <x-pqrs.tarjeta titulo="Promedio por día" :valor="$d1($indicadores['porDia'])" icono="calendar-days" nota="PQRS ÷ días calendario" />
          <x-pqrs.tarjeta titulo="Promedio por semana" :valor="$d1($indicadores['porSemana'])" icono="calendar-range" nota="Promedio por día × 7" />
          <x-pqrs.tarjeta titulo="Antigüedad promedio" :valor="$d1($indicadores['antiguedad']) . ' días'" icono="clock" nota="TRANKI no muestra la fecha de respuesta; el tiempo de respuesta está en BD Contención" />
        </div>
        <h3 class="mt-6 font-semibold text-gray-900">PQRS {{ $diario ? 'por día' : 'por semana' }} de creación</h3>
        <p class="mb-3 text-sm text-gray-600">Pasa el cursor sobre una barra para ver el número.</p>
        <x-pqrs.barras :serie="$serie" id="tranki-entradas" :titulo="'PQRS de TRANKI por ' . ($diario ? 'día' : 'semana') . ' de creación'" />
      </section>
    @endif

    @if ($detalle === null)
      <p class="text-sm text-gray-600">El desglose por tipo y fecha estará disponible después de la siguiente carga exitosa.</p>
    @elseif ($detalle->isEmpty())
      <p class="text-sm text-gray-600">No hay PQRS en el alcance consultado.</p>
    @else
      <section>
        <h2 class="mb-3 font-semibold text-gray-900">Por tipo de PQRS</h2>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
          @foreach ($tipos as $tipo => $total)
            <x-tailadmin.metric-card :title="$tipo" :value="n0($total)" icon="file-text" />
          @endforeach
        </div>
      </section>

      <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
        <h2 class="px-5 py-4 font-semibold text-gray-900">Antigüedad de las PQRS</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-y border-gray-100 bg-gray-50 text-gray-700">
              <tr>
                @foreach (['Tipo', 'Estado', 'Fecha de creación', 'Días calendario', 'Semáforo'] as $columna)
                  <th scope="col" class="whitespace-nowrap px-5 py-3">{{ $columna }}</th>
                @endforeach
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              @foreach ($detalle as $caso)
                @php
                  $dias = $caso['dias'];
                  [$clase, $etiqueta] = match (true) {
                      $dias === null => ['bg-gray-100 text-gray-700', 'Fecha no válida'],
                      $dias > 3 => ['bg-red-100 text-red-800', 'Rojo · 4 días o más'],
                      $dias >= 2 => ['bg-orange-100 text-orange-800', 'Naranja · 2 a 3 días'],
                      default => ['bg-green-100 text-green-800', 'Verde · 0 a 1 día'],
                  };
                @endphp
                <tr>
                  <td class="px-5 py-3">{{ $caso['tipo'] }}</td>
                  <td class="px-5 py-3">{{ $caso['estado'] }}</td>
                  <td class="whitespace-nowrap px-5 py-3 tabular-nums">{{ $caso['fecha'] }}</td>
                  <td class="px-5 py-3 tabular-nums">{{ $dias ?? '—' }}</td>
                  <td class="px-5 py-3"><span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium {{ $clase }}">{{ $etiqueta }}</span></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </section>
    @endif
  @endif
  @if ($enCurso)
    <script>setTimeout(() => location.reload(), 3000);</script>
  @endif
@endsection
