{{-- Resumen del cupo PGP (portado de dashboard-pgp/public/index.php). Los cálculos vienen de App\Services\Pgp\Indicadores. --}}
@extends('layouts.app', ['activo' => 'resumen'])
@section('titulo', 'Resumen')

@section('contenido')
@if ($f->esGlobal())
<section class="rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-700">
  <h2 class="font-bold text-slate-900">¿Por qué el cupo global difiere de la nota técnica?</h2>
  <p class="mt-2">El Resumen suma <strong>{{ n0($f->cupo) }} cupos mensuales</strong> de los {{ count(config('pgp.cups')) }} servicios configurados. La maestra tiene <strong>13.379 citas esperadas</strong> en 17 servicios. Los 692 cupos adicionales corresponden a terapias alternativas (890214, 16 cupos) y psicoterapia ABA (142, 676 cupos).</p>
  <p class="mt-2"><strong>Fuente del cupo.</strong> La meta mensual toma como base la columna H, «CANT. ESP.», de la hoja «Nota Tecnica» del archivo corregido de agosto de 2026. <a class="text-primary underline" href="{{ route('nota-tecnica') }}">Ver nota técnica maestra</a></p>
  <p class="mt-2"><strong>Fuente de las citas.</strong> GCI registra las citas en CIT_CITA. El Resumen filtra por fecha de cita (CITFECHA), servicio (CITCUPSQX) y entidad Comfenalco Valle EPS (GE_TERCEROS). La ejecución divide las citas sin cancelar del mes entre los {{ n0($f->cupo) }} cupos.</p>
  <p class="mt-2"><strong>Fuente de «Aperturados».</strong> Esta cifra cuenta los espacios abiertos en la agenda de GCI para todas las entidades de las jornadas seleccionadas (CIT_HORARIOS y CIT_HORARIOSDET). Los bloqueos provienen de CIT_BLOQUEOHORA y la ocupación se comprueba con las citas sin cancelar.</p>
</section>
@else
<p class="text-sm text-slate-700">Las citas provienen de GCI. El cupo usa la cantidad esperada de agosto de 2026 para el CUPS o conjunto seleccionado.
  <a class="text-primary underline" href="{{ route('nota-tecnica') }}">Consultar nota técnica maestra y fuentes</a>
</p>
@endif
<div class="flex min-w-0 flex-col gap-4 rounded-2xl bg-slate-50 p-3 sm:p-5 xl:gap-5">
@if ($error)
  <x-panel-error :mensaje="$error" />
@else
@php
  $disp = $ind['disponibles'];
  $prio = $ind['prio'];
  $g    = $ind['grafica'];
  $tarjeta = 'rounded-2xl border border-slate-200 bg-white p-5 md:p-6';
  $tonoAzul = 'bg-blue-50 text-blue-700';
  $sec = [
      ['% ejecución del PGP', p1($ind['ejec'] ?? 0), $ind['difEjec'], true, ' pts', 'chart-pie', 'Agendadas sin canceladas ÷ cupo', $tonoAzul],
      ['Inasistencia', $ind['inas'] === null ? '—' : p1($ind['inas']), $ind['difInas'], false, ' pts', 'user-x', 'Incumplidas ÷ (atendidas + incumplidas)', 'bg-error-container text-on-error-container'],
      ['Cancelación', $ind['canc'] === null ? '—' : p1($ind['canc']), $ind['difCanc'], false, ' pts', 'calendar-x', 'Canceladas ÷ total de citas', 'bg-warning-container text-on-warning-container'],
      ['Sesiones por paciente', $ind['ses'] === null ? '—' : number_format($ind['ses'], 1, ',', '.'), $ind['difSes'], true, '', 'repeat', 'Agendadas ÷ pacientes distintos (' . n0($act['pacientes']) . ')', $tonoAzul],
  ];
@endphp

@if ($electro)
<section aria-label="Electrodiagnóstico en unidades" class="{{ $tarjeta }} border-blue-200">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <h2 class="font-semibold text-slate-900">Electrodiagnóstico en unidades (EMG + NC)</h2>
      <p class="mt-1 max-w-3xl text-sm text-slate-600">Así se factura: una unidad es una extremidad (EMG 930860) o un nervio (NC 891509), una fila del RIPS. Las tarjetas de abajo cuentan citas.</p>
    </div>
    <x-icono-chip n="gauge" :tono="$tonoAzul" />
  </div>
  <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div><p class="text-sm text-slate-600">Unidades atendidas</p><p class="text-3xl font-bold tabular-nums text-slate-900">{{ n0($electro['atendidas']) }}</p></div>
    <div><p class="text-sm text-slate-600">Cupo conjunto EMG + NC</p><p class="text-3xl font-bold tabular-nums text-slate-900">{{ n0($electro['cupo']) }}</p></div>
    <div><p class="text-sm text-slate-600">Ejecución en unidades</p><p class="text-3xl font-bold tabular-nums text-slate-900">{{ p1(pct($electro['atendidas'], $electro['cupo']) ?? 0) }}</p></div>
  </div>
  <p class="mt-3 text-xs text-slate-600">Además, {{ n0($electro['programadas']) }} unidades en citas asignadas aún sin atender. Fuente: sesiones ordenadas de GCI (HISSESIONES.HISNROSESIONES), validado contra el RIPS de octubre y la facturación de noviembre de 2026. GCI no separa cuántas son de EMG y cuántas de NC.</p>
</section>
@endif

<!-- Fila 1: KPIs principales -->
<section aria-label="Indicadores principales del cupo PGP" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-5">
  <article class="{{ $tarjeta }} flex min-w-0 flex-col justify-between gap-4">
    <div class="flex items-center justify-between gap-2">
      <span class="font-body text-body-sm text-on-surface-variant inline-flex items-center gap-1.5">Cupo PGP del mes
        <span class="text-outline" title="{{ $f->esGlobal() ? 'Suma de la CANT. ESP. de los CUPS de la nota técnica de agosto 2026' : 'CANT. ESP. de la nota técnica de agosto 2026' }}"><x-icono n="info" c="w-4 h-4" /></span></span>
      <x-icono-chip n="target" :tono="$tonoAzul" />
    </div>
    <div class="font-headline text-3xl font-bold tracking-tight text-slate-900 tabular-nums">{{ n0($ind['cupo']) }}</div>
    <div class="flex items-center gap-2 flex-wrap">
      <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-surface-container text-on-surface-variant font-label text-label-md tabular-nums">{{ $ind['diasHabiles'] }} días hábiles</span>
      <span class="font-body text-body-sm text-on-surface-variant">{{ n0(round($ind['cupoDiario'])) }} por día</span>
    </div>
  </article>

  <article class="{{ $tarjeta }} flex min-w-0 flex-col justify-between gap-4">
    <div class="flex items-center justify-between gap-2">
      <span class="font-body text-body-sm text-on-surface-variant">Citas agendadas</span>
      <span title="Todas las citas del mes en GCI, en cualquier estado (incluye canceladas)"><x-icono-chip n="calendar-check" :tono="$tonoAzul" /></span>
    </div>
    <div class="flex items-baseline gap-2 flex-wrap">
      <span class="font-headline text-3xl font-bold tracking-tight text-slate-900 tabular-nums">{{ n0($act['total']) }}</span>
      <x-badge-variacion :v="variacion($act['total'], $ant['total'])" />
    </div>
    <!-- Desglose: válidas (cuentan contra el cupo) vs canceladas -->
    <div class="flex flex-col gap-1.5">
      <div class="w-full h-2 rounded-full bg-chart-muted overflow-hidden flex gap-0.5">
        <div class="h-full bg-blue-600" style="width: {{ number_format(pct($act['sinCanc'], $act['total']) ?? 0, 2, '.', '') }}%"></div>
        <div class="h-full bg-outline" style="width: {{ number_format(pct($act['canceladas'], $act['total']) ?? 0, 2, '.', '') }}%"></div>
      </div>
      <div class="flex items-center justify-between gap-2 font-label text-label-md tabular-nums">
        <span class="inline-flex items-center gap-1.5 text-on-surface" title="Todos los estados excepto canceladas: es lo que cuenta contra el cupo PGP">
          <span class="w-2 h-2 rounded-full bg-blue-600"></span>{{ n0($act['sinCanc']) }} válidas</span>
        <span class="inline-flex items-center gap-1.5 text-on-surface-variant" title="Citas canceladas: no cuentan contra el cupo">
          <span class="w-2 h-2 rounded-full bg-outline"></span>{{ n0($act['canceladas']) }} canceladas</span>
      </div>
    </div>
  </article>

  <article class="{{ $tarjeta }} flex min-w-0 flex-col justify-between gap-4">
    <div class="flex items-center justify-between gap-2">
      <span class="font-body text-body-sm text-on-surface-variant">Reserva prioritarios</span>
      <x-icono-chip n="shield-check" :tono="$tonoAzul" />
    </div>
    @if ($prio === null)
      <div class="font-headline text-3xl font-bold tracking-tight text-slate-400 tabular-nums">—</div>
      <div class="flex items-center gap-2">
        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-warning-container text-on-warning-container font-label text-label-md">Pendiente</span>
        <span class="font-body text-body-sm text-on-surface-variant">proyección de TRANQUI</span>
      </div>
    @else
      <div class="font-headline text-3xl font-bold tracking-tight text-slate-900 tabular-nums">{{ n0($prio) }}</div>
      <div class="font-body text-body-sm text-on-surface-variant">{{ p1(pct($prio, $ind['cupo'])) }} del cupo</div>
    @endif
  </article>

  <article class="{{ $tarjeta }} flex min-w-0 flex-col justify-between gap-4">
    <div class="flex items-center justify-between gap-2">
      <span class="font-label text-label-md {{ $disp < 0 ? 'text-on-error-container' : 'text-blue-800' }}">
        {{ $disp < 0 ? 'Agendado por encima del PGP' : 'Disponibles sin pasar PGP' }}
      </span>
      @if ($disp < 0)
        <x-icono-chip n="triangle-alert" tono="bg-error-container text-on-error-container" />
      @else
        <x-icono-chip n="badge-check" tono="bg-success-container text-on-success-container" />
      @endif
    </div>
    <div class="font-headline text-3xl font-bold tracking-tight text-slate-900 tabular-nums">{{ $disp < 0 ? '+' . n0(-$disp) : n0($disp) }}</div>
    <div class="font-body text-body-sm text-on-surface-variant">
      {{ $prio === null ? 'Cupo − agendadas sin canceladas (sin descontar prioritarios)' : 'Cupo − agendadas sin canceladas − prioritarios' }}
    </div>
  </article>
</section>

<!-- Fila 2: KPIs secundarios -->
<section aria-label="Indicadores operativos" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-5">
  @foreach ($sec as [$tit, $txt, $var, $subirBueno, $uni, $ico, $ayuda, $tono])
  <article class="{{ $tarjeta }} flex min-w-0 items-start justify-between gap-3" title="{{ $ayuda }}">
    <div class="flex flex-col gap-1">
      <span class="font-body text-body-sm text-on-surface-variant">{{ $tit }}</span>
      <div class="flex flex-wrap items-baseline gap-2">
        <span class="font-headline text-2xl font-bold tracking-tight text-slate-900 tabular-nums">{{ $txt }}</span>
        <x-badge-variacion :v="$var" :subir-es-bueno="$subirBueno" :unidad="$uni" />
      </div>
      <span class="font-label text-label-sm text-on-surface-variant">vs mes anterior</span>
    </div>
    <span class="w-11 h-11 rounded-full {{ $tono }} flex items-center justify-center shrink-0"><x-icono :n="$ico" c="w-6 h-6" /></span>
  </article>
  @endforeach
</section>

<!-- Fila 3: gráfica por día + capacidad -->
<section class="grid grid-cols-1 items-stretch gap-4 2xl:grid-cols-12 2xl:gap-5">
  <article class="2xl:col-span-8 {{ $tarjeta }} min-w-0 flex flex-col justify-between gap-5">
    <div class="flex flex-wrap items-start justify-between gap-4">
      <div class="flex flex-col gap-1.5">
        <h2 class="font-headline text-headline-md text-on-surface flex items-center gap-2"><span class="text-primary"><x-icono n="chart-column" /></span>Agendadas por día hábil vs cupo diario</h2>
        <div class="flex items-center gap-3">
          <span class="font-display text-headline-lg text-on-surface tabular-nums">{{ n0($act['sinCanc']) }}
            <span class="text-body-md text-on-surface-variant font-normal">/ {{ n0($ind['cupo']) }} citas sin canceladas</span></span>
        </div>
      </div>
      <div class="flex flex-col items-start gap-2.5">
        <div class="inline-flex items-center gap-2.5 px-3 py-1.5 rounded-full bg-blue-50 border border-blue-100">
          <span class="font-label text-label-md text-blue-800 inline-flex items-center gap-1.5"><x-icono n="target" c="w-4 h-4" />PGP alcanzado</span>
          <span class="font-label text-label-lg text-blue-800 tabular-nums font-semibold">{{ number_format($ind['ejec'] ?? 0, 0, ',', '.') }}%</span>
        </div>
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 font-label text-label-md text-on-surface-variant">
          <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-error"></span>Sobre el cupo diario</span>
          <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-blue-600"></span>En el rango (90–100%)</span>
          <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-warning"></span>Por debajo</span>
        </div>
      </div>
    </div>

    <x-tailadmin.area-citas :columnas="$g['columnas']" :cupo="$ind['cupoDiario']" :fuera-habil="$g['fueraHabil']" />
  </article>

  <article class="2xl:col-span-4 {{ $tarjeta }} min-w-0 flex flex-col justify-between gap-5">
    <div class="flex flex-col gap-1.5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-headline text-headline-md text-on-surface flex items-center gap-2"><span class="text-primary"><x-icono n="gauge" /></span>Capacidad del mes</h2>
        @if (! $cap['aperturados'])
          <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-warning-container text-on-warning-container font-label text-label-md whitespace-nowrap"><x-icono n="calendar-off" c="w-3.5 h-3.5" />Sin agenda abierta</span>
        @elseif ($cap['disponibles'] > 0)
          <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-success-container text-on-success-container font-label text-label-md whitespace-nowrap"><x-icono n="circle-check" c="w-3.5 h-3.5" />Con espacios</span>
        @else
          <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-error-container text-on-error-container font-label text-label-md whitespace-nowrap"><x-icono n="circle-x" c="w-3.5 h-3.5" />Agenda llena</span>
        @endif
      </div>
      <p class="font-body text-body-sm text-on-surface-variant">
        Agenda de {{ nombreMes($f->mes) }} en las {{ n0($cap['jornadas']) }} jornadas donde se agenda {{ $f->esGlobal() ? 'algún CUPS de la nota técnica' : 'este CUPS' }} (todas las entidades)
      </p>
    </div>

    @php
      $asignados = number_format($ind['wOcup'], 4, '.', '');
      $conBloqueos = number_format($ind['wOcup'] + $ind['wBloq'], 4, '.', '');
    @endphp
    <div class="mx-auto grid aspect-square w-44 place-items-center rounded-full bg-slate-100 p-4"
         @if ($cap['aperturados'])
         style="background: conic-gradient(#465fff 0% {{ $asignados }}%, #818cf8 {{ $asignados }}% {{ $conBloqueos }}%, #7dd3fc {{ $conBloqueos }}% 100%)"
         @endif>
      <div class="grid h-full w-full place-content-center rounded-full bg-white text-center">
        <span class="font-headline text-3xl font-bold text-slate-900 tabular-nums">{{ p1($ind['ocupPct']) }}</span>
        <span class="text-xs text-slate-600">Ocupación actual</span>
      </div>
    </div>

    <dl class="divide-y divide-outline-variant border-t border-outline-variant">
      <div class="py-2.5 flex items-center justify-between"><dt class="font-body text-body-md text-on-surface-variant flex items-center gap-2"><span class="text-primary"><x-icono n="calendar-range" c="w-4 h-4" /></span>Aperturados</dt><dd class="font-label text-label-lg text-on-surface tabular-nums">{{ n0($cap['aperturados']) }}</dd></div>
      <div class="py-2.5 flex items-center justify-between"><dt class="font-body text-body-md text-on-surface-variant flex items-center gap-2"><span class="text-indigo-500"><x-icono n="lock" c="w-4 h-4" /></span>Bloqueados</dt><dd class="font-label text-label-lg text-on-surface tabular-nums">{{ n0($cap['bloqueados']) }}</dd></div>
      <div class="py-2.5 flex items-center justify-between"><dt class="font-body text-body-md text-on-surface-variant flex items-center gap-2"><span class="text-blue-700"><x-icono n="user-check" c="w-4 h-4" /></span>Asignados</dt><dd class="font-label text-label-lg text-blue-800 tabular-nums">{{ n0($cap['ocupados']) }}</dd></div>
      <div class="py-2.5 flex items-center justify-between"><dt class="font-body text-body-md text-on-surface-variant flex items-center gap-2"><span class="text-sky-600"><x-icono n="circle-check" c="w-4 h-4" /></span>Disponibles</dt><dd class="font-label text-label-lg text-on-success-container tabular-nums">{{ n0($cap['disponibles']) }}</dd></div>
    </dl>
  </article>
</section>
@endif
</div>
@endsection
