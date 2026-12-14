@extends('layouts.app')
@section('titulo', 'PQRS · BD Contención')
@section('estado-datos')
  <p class="text-sm text-gray-600">
    Pre-quejas antes de volverse queja o tutela
    @isset($archivo)
      · Excel de OneDrive actualizado el <time datetime="{{ $modificado->format(DATE_ATOM) }}">{{ $modificado->format('d/m/Y H:i') }}</time>
    @endisset
  </p>
@endsection
@section('contenido')
  @if ($error)
    <section class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6">
      <h2 class="flex items-center gap-2 font-semibold text-gray-900"><span class="text-error"><x-icono n="circle-alert" /></span>No se pudo leer la BD Contención</h2>
      <p class="mt-1 text-sm text-gray-600">{{ $error }}</p>
    </section>
  @else
    @php
      $diario = $entradas['agrupado'] === 'dia';
      $serie = array_map(fn ($p) => [
          'etiqueta' => etiquetaDia($p['inicio']),
          'valor' => $p['valor'],
          'detalle' => ($diario ? etiquetaDia($p['inicio']) : 'Semana del ' . etiquetaDia($p['inicio'])) . ': ' . n0($p['valor']) . ' casos',
      ], $entradas['serie']);
      $d1 = fn ($n) => $n === null ? '—' : number_format($n, 1, ',', '.');
    @endphp

    <section class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="font-semibold text-gray-900">Indicadores</h2>
          <p class="text-sm text-gray-600">Del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }} · {{ $entradas['dias'] === 1 ? '1 día' : n0($entradas['dias']) . ' días' }} calendario</p>
        </div>
        <form method="get">
          <label class="relative inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800 shadow-sm">
            <span class="text-primary"><x-icono n="calendar" c="w-4 h-4" /></span>
            <span class="text-slate-600">Periodo</span>
            <select name="periodo" class="pill-select min-h-10 text-sm" onchange="this.form.submit()">
              @foreach (['semana' => 'Esta semana', '30' => 'Últimos 30 días', '90' => 'Últimos 90 días', '365' => 'Últimos 12 meses', 'todo' => 'Todo'] as $valor => $nombre)
                <option value="{{ $valor }}" @selected($periodo === $valor)>{{ $nombre }}</option>
              @endforeach
              <optgroup label="Mes">
                @foreach ($meses as $m)
                  <option value="{{ $m }}" @selected($periodo === $m)>{{ nombreMes($m) }}</option>
                @endforeach
              </optgroup>
            </select>
            <span class="pointer-events-none absolute right-3 text-on-surface-variant"><x-icono n="chevron-down" c="w-4 h-4" /></span>
          </label>
          <noscript><button class="ml-2 rounded-xl border border-slate-300 px-3 py-2 text-sm">Ver</button></noscript>
        </form>
      </div>

      <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-pqrs.tarjeta titulo="Pendientes por gestionar hoy" :valor="n0($pendientes->count())" icono="triangle-alert" resalta
                        nota="Estado distinto de «Gestionado» en el Excel, de cualquier fecha" />
        <x-pqrs.tarjeta titulo="Casos que entraron" :valor="n0($entradas['total'])" icono="clipboard-list" nota="En el periodo elegido" />
        <x-pqrs.tarjeta titulo="Promedio por día" :valor="$d1($entradas['porDia'])" icono="calendar-days" nota="Casos ÷ días calendario" />
        <x-pqrs.tarjeta titulo="Promedio por semana" :valor="$d1($entradas['porSemana'])" icono="calendar-range" nota="Promedio por día × 7" />
        <x-pqrs.tarjeta titulo="Tiempo de respuesta promedio" :valor="$respuesta['promedio'] === null ? '—' : $d1($respuesta['promedio']) . ' días'" icono="clock"
                        :nota="$respuesta['mediana'] === null ? 'Sin casos respondidos' : 'Mediana: ' . $d1($respuesta['mediana']) . ' días · de Fecha de Atención a Fecha de Respuesta'" />
        <x-pqrs.tarjeta titulo="Con respuesta" :valor="n0($respuesta['respondidas'])" icono="circle-check" :nota="p1(pct($respuesta['respondidas'], $entradas['total']) ?? 0) . ' de los casos'" />
        <x-pqrs.tarjeta titulo="Gestionados sin Fecha de Respuesta" :valor="n0($gestionadosSinFecha)" icono="calendar-x"
                        :nota="'En el periodo. No entran al tiempo de respuesta' . ($fechasErradas ? ' · ' . n0($fechasErradas) . ' más con fecha anterior a la de atención' : '')" />
      </div>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6">
      <h2 class="font-semibold text-gray-900">Casos que entran {{ $diario ? 'por día' : 'por semana' }}</h2>
      <p class="mb-3 text-sm text-gray-600">Según la Fecha de Atención{{ $diario ? '' : '. Cada barra es una semana de lunes a domingo' }}. Pasa el cursor sobre una barra para ver el número.</p>
      <x-pqrs.barras :serie="$serie" id="contencion-entradas" :titulo="'Casos de la BD Contención por ' . ($diario ? 'día' : 'semana')" />
    </section>

    <div class="grid gap-3 lg:grid-cols-3">
      <section class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6">
        <h2 class="font-semibold text-gray-900">Tiempo de respuesta</h2>
        <p class="mb-4 text-sm text-gray-600">Casos respondidos, por días calendario</p>
        <x-pqrs.barras-h :datos="$respuesta['rangos']" />
      </section>
      <section class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6">
        <h2 class="font-semibold text-gray-900">Canal de atención</h2>
        <p class="mb-4 text-sm text-gray-600">Por dónde llegó el caso</p>
        <x-pqrs.barras-h :datos="$canales" />
      </section>
      <section class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6">
        <h2 class="font-semibold text-gray-900">Prioridad</h2>
        <p class="mb-4 text-sm text-gray-600">Como viene en el Excel</p>
        <x-pqrs.barras-h :datos="$prioridades" />
      </section>
    </div>

    <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
      <div class="px-5 py-4">
        <h2 class="font-semibold text-gray-900">Pendientes por gestionar hoy</h2>
        <p class="text-sm text-gray-600">{{ n0($pendientes->count()) }} con estado distinto de «Gestionado» en el Excel, del más antiguo al más reciente{{ $pendientes->count() > 100 ? ' (se muestran los primeros 100)' : '' }}</p>
      </div>
      @if ($pendientes->isEmpty())
        <p class="px-5 pb-5 text-sm text-gray-600">No hay casos pendientes: todos están gestionados.</p>
      @else
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-y border-gray-100 bg-gray-50 text-gray-700">
              <tr>
                @foreach (['Id caso', 'Fecha de atención', 'Días esperando', 'Canal', 'Prioridad', 'Servicio', 'Estado'] as $columna)
                  <th scope="col" class="whitespace-nowrap px-5 py-3">{{ $columna }}</th>
                @endforeach
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              @foreach ($pendientes->take(100) as $caso)
                <tr>
                  <td class="whitespace-nowrap px-5 py-3 font-medium">{{ $caso['id'] }}</td>
                  <td class="whitespace-nowrap px-5 py-3 tabular-nums">{{ \Carbon\Carbon::parse($caso['fecha'])->format('d/m/Y') }}</td>
                  <td class="px-5 py-3 tabular-nums">{{ n0($caso['espera']) }}</td>
                  <td class="px-5 py-3">{{ $caso['canal'] }}</td>
                  <td class="px-5 py-3">{{ $caso['prioridad'] ?: '—' }}</td>
                  <td class="px-5 py-3">{{ $caso['cups'] }} {{ $caso['servicio'] ? '· ' . $caso['servicio'] : '' }}</td>
                  <td class="px-5 py-3">{{ $caso['estado'] }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>
  @endif
@endsection
