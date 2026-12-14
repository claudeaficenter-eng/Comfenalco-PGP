@extends('layouts.app', ['activo' => 'agendas'])

@section('titulo', 'Agendas')

@section('estado-datos')
  <p class="font-body text-body-sm text-on-surface-variant flex flex-wrap items-center gap-1.5">
    @if ($consulta)
      <x-icono n="clock" c="w-4 h-4" /> Consulta GCI del {{ $consulta->format('d/m/Y H:i') }}
    @else
      <span class="text-error">Datos no disponibles</span>
    @endif
    <a href="{{ route('agendas', $f->query() + array_filter(['sede' => $sede]) + ['actualizar' => 1]) }}" class="ml-2 inline-flex items-center gap-1 font-label text-primary hover:underline">
      <x-icono n="refresh-cw" c="w-4 h-4" /> Actualizar
    </a>
  </p>
@endsection

@section('acciones-filtro')@endsection

@section('contenido')
  @php
    $totales = $datos['totales'];
    $efectiva = $totales['ocupados'] + $totales['libres'];
    $brecha = $datos['cupoBase'] - $efectiva;
    $th = 'px-3 py-2.5 font-label text-label-md text-on-surface-variant';
    $td = 'px-3 py-2.5 font-body text-body-sm tabular-nums';
  @endphp

  <section aria-labelledby="metas-agenda" class="rounded-lg border border-outline-variant bg-surface p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h2 id="metas-agenda" class="font-headline text-headline-md text-primary">Cupos esperados · {{ $datos['compartido'] ?? $f->nombre }}</h2>
        <p class="mt-1 text-body-sm text-on-surface-variant">
          {{ implode(' + ', $datos['codigos']) }} · {{ nombreMes($f->mes) }}
          @if ($datos['compartido']) · Capacidad compartida @endif
        </p>
      </div>
      @if ($f->mes !== config('agendas.mes_referencia'))
        <p class="rounded bg-warning-container px-3 py-1.5 text-label-md text-on-warning-container">Referencia provisional · {{ $referencia }}</p>
      @endif
    </div>

    <div class="mt-4 overflow-x-auto">
      <table class="w-full text-left">
        <thead class="bg-surface-container-low">
          <tr><th scope="col" class="{{ $th }}">Meta mensual</th><th scope="col" class="{{ $th }} text-right">Cupos esperados</th><th scope="col" class="{{ $th }} text-right">Diferencia frente a capacidad efectiva</th></tr>
        </thead>
        <tbody class="divide-y divide-outline-variant">
            <tr>
              <th scope="row" class="{{ $td }} text-left font-semibold">Nota técnica</th>
              <td class="{{ $td }} text-right text-title-md">{{ n0($datos['cupoBase']) }}</td>
              <td class="{{ $td }} text-right">
                @if ($mes === null)
                  <span class="text-on-surface-variant">Datos no disponibles</span>
                @else
                  <span class="font-semibold {{ $brecha > 0 ? 'text-on-warning-container' : 'text-on-success-container' }}">
                    @if ($brecha > 0) Faltan {{ n0($brecha) }}
                    @elseif ($brecha < 0) {{ n0(abs($brecha)) }} por encima
                    @else Meta exacta @endif
                  </span>
                @endif
              </td>
            </tr>
            <tr class="text-on-surface-variant">
              <th scope="row" class="{{ $td }} text-left font-medium">Ajuste por inasistencia</th>
              <td colspan="2" class="{{ $td }} text-right">Desactivado · pendiente de validación</td>
            </tr>
        </tbody>
      </table>
    </div>
  </section>

  <section aria-labelledby="agenda-gci" class="rounded-lg border border-outline-variant bg-surface p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 id="agenda-gci" class="font-headline text-headline-md text-primary">Agenda de Comfenalco en GCI</h2>
      @if ($mes !== null)
        @php
          $alerta = match (true) {
              $totales['abiertos'] === 0 => ['Sin agenda', 'bg-surface-container-low text-on-surface-variant'],
              $efectiva < $datos['cupoBase'] => ['Faltan cupos', 'bg-warning-container text-on-warning-container'],
              default => ['Meta cubierta', 'bg-success-container text-on-success-container'],
          };
        @endphp
        <span class="rounded-full px-3 py-1 text-label-md {{ $alerta[1] }}" title="Comparado con la meta de la nota técnica">{{ $alerta[0] }}</span>
      @endif
    </div>

    @if ($mes === null)
      <p role="status" class="mt-3 rounded bg-warning-container p-3 text-body-sm text-on-warning-container">Datos no disponibles. GCI no respondió a la consulta de agendas.</p>
    @else
      <dl class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-5">
        @foreach (['Abiertos en CAP' => $totales['abiertos'], 'Bloqueados' => $totales['bloqueados'], 'Capacidad efectiva' => $efectiva, 'Ocupados por Comfenalco' => $totales['ocupados'], 'Disponibles' => $totales['libres']] as $nombre => $total)
          @php $destacado = $nombre === 'Capacidad efectiva'; @endphp
          <div class="rounded border border-outline-variant px-3 py-2.5 {{ $destacado ? 'bg-success-container' : 'bg-surface-container-lowest' }}">
            <dt class="text-label-md {{ $destacado ? 'text-on-success-container' : 'text-on-surface-variant' }}">{{ $nombre }}</dt>
            <dd class="mt-1 text-headline-lg tabular-nums {{ $destacado ? 'text-on-success-container' : 'text-primary' }}">{{ n0($total) }}</dd>
          </div>
        @endforeach
      </dl>
      <p class="mt-3 text-body-sm text-on-surface-variant">
        <strong>Capacidad efectiva = cupos de Comfenalco ya ocupados + disponibles en CAP.</strong>
        Se descuentan los bloqueos y los {{ n0($totales['ocupadosOtras']) }} cupos ocupados por otras entidades.
        Los cupos libres en CAP son compartidos.
      </p>
      @if (! $mes['usaConvenciones'] || $mes['sinClasificar'])
        <p class="mt-3 rounded bg-warning-container p-3 text-body-sm text-on-warning-container">
          @if (! $mes['usaConvenciones']) Clasificación provisional por nombre de jornada. Hace falta consultar convenciones para verificar la asignación por servicio y especialista. @endif
          @if ($mes['sinClasificar']) Los cupos de las jornadas sin clasificar aparecen aparte y quedan fuera de la brecha. @endif
        </p>
      @endif
    @endif
  </section>

  @if ($mes !== null)
    <section aria-labelledby="turnos-agenda" class="rounded-lg border border-outline-variant bg-surface p-5">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 id="turnos-agenda" class="font-headline text-headline-md text-primary">Cómo van los turnos</h2>
          <p class="mt-1 text-body-sm text-on-surface-variant">Citas de Comfenalco por sede y jornada. Si una cita se registró en ARL, aparece aquí con su estado.</p>
        </div>
        <form action="{{ route('agendas') }}" method="get" class="flex items-center gap-2">
          <input type="hidden" name="mes" value="{{ $f->mes }}">
          <input type="hidden" name="cups" value="{{ $f->cups }}">
          <label for="agendas-sede" class="text-label-md">Sede</label>
          <select id="agendas-sede" name="sede" class="rounded border border-outline-variant px-3 py-1.5 text-label-md" onchange="this.form.submit()">
            <option value="">Todas las sedes</option>
            @foreach ($sedes as $valor => $etiqueta)
              <option value="{{ $valor }}" @selected($sede === $valor)>{{ $etiqueta }}</option>
            @endforeach
          </select>
          <noscript><button class="rounded border border-outline-variant px-2 py-1 text-label-md">Filtrar</button></noscript>
        </form>
      </div>

      <div class="mt-4 overflow-x-auto">
        <table class="w-full text-left">
          <thead class="bg-surface-container-low">
            <tr>
              <th scope="col" class="{{ $th }} whitespace-nowrap">Fecha</th>
              <th scope="col" class="{{ $th }}">Sede</th>
              <th scope="col" class="{{ $th }}">Jornada</th>
              <th scope="col" class="{{ $th }} text-right">Abiertos</th>
              <th scope="col" class="{{ $th }} text-right">Bloqueados</th>
              <th scope="col" class="{{ $th }} text-right">Ocupados por Comfenalco</th>
              <th scope="col" class="{{ $th }} text-right">Disponibles</th>
              <th scope="col" class="{{ $th }}">Citas Comfenalco</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-outline-variant">
            @forelse ($detalle as $fila)
              <tr>
                <td class="{{ $td }} whitespace-nowrap"><time datetime="{{ $fila['fecha'] }}">{{ etiquetaDia($fila['fecha']) }}</time></td>
                <td class="{{ $td }}">{{ $sedes[$fila['sede'] ?: 'sin-sede'] }}</td>
                <th scope="row" class="{{ $td }} text-left font-semibold">
                  {{ $fila['jornada'] }}
                  @if ($fila['arl'])<span class="ml-1 rounded bg-warning-container px-1.5 py-0.5 text-label-sm text-on-warning-container">ARL</span>@endif
                </th>
                <td class="{{ $td }} text-right">{{ $fila['arl'] ? '—' : n0($fila['abiertos']) }}</td>
                <td class="{{ $td }} text-right">{{ $fila['arl'] ? '—' : n0($fila['bloqueados']) }}</td>
                <td class="{{ $td }} text-right">{{ $fila['arl'] ? '—' : n0($fila['ocupados']) }}</td>
                <td class="{{ $td }} text-right font-semibold text-on-success-container">{{ $fila['arl'] ? '—' : n0($fila['libres']) }}</td>
                <td class="{{ $td }}">
                  <ul class="flex flex-wrap gap-x-3 gap-y-1">
                    @foreach (config('pgp.estados') as $estado => $etiqueta)
                      @if ($fila['estados'][$estado] ?? 0)
                        <li class="whitespace-nowrap">{{ $etiqueta }} <strong>{{ n0($fila['estados'][$estado]) }}</strong></li>
                      @endif
                    @endforeach
                    @php $otros = array_sum(array_diff_key($fila['estados'], config('pgp.estados'))); @endphp
                    @if ($otros)<li>Otros <strong>{{ n0($otros) }}</strong></li>@endif
                    @if ($fila['asignadasPasadas'])
                      <li class="text-on-warning-container">{{ n0($fila['asignadasPasadas']) }} de las asignadas ya pasaron</li>
                    @endif
                  </ul>
                  @if (! $fila['estados'])<span class="text-on-surface-variant">Sin citas</span>@endif
                </td>
              </tr>
            @empty
              <tr><td colspan="8" class="{{ $td }} text-on-surface-variant">No hay cupos ni citas para los filtros elegidos.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    @if ($mes['sinClasificar'])
      <details class="rounded-lg border border-outline-variant bg-surface p-5">
        <summary class="cursor-pointer font-headline text-headline-md text-primary">Jornadas sin clasificar en {{ nombreMes($f->mes) }} · {{ n0(count($mes['sinClasificar'])) }} por revisar</summary>
        <table class="mt-3 w-full text-left">
          <thead class="bg-surface-container-low">
            <tr><th scope="col" class="{{ $th }}">Jornada</th><th scope="col" class="{{ $th }}">Especialista</th><th scope="col" class="{{ $th }} text-right">Cupos abiertos</th></tr>
          </thead>
          <tbody class="divide-y divide-outline-variant">
            @foreach ($mes['sinClasificar'] as $fila)
              <tr><td class="{{ $td }}">{{ $fila['jornada'] }}</td><td class="{{ $td }}">{{ $fila['especialista'] ?: 'Sin identificar' }}</td><td class="{{ $td }} text-right">{{ n0($fila['abiertos']) }}</td></tr>
            @endforeach
          </tbody>
        </table>
      </details>
    @endif
  @endif
@endsection
