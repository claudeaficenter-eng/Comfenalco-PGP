@extends('layouts.app', ['activo' => 'nota-tecnica'])
@section('titulo', 'Nota técnica maestra')
@section('estado-datos')
<p class="text-sm text-slate-600">Agosto 2026 · hoja «Nota Tecnica» de nota_tecnica_2026_08_corregida.xlsx</p>
@endsection
@section('contenido')

<div class="min-w-0 overflow-x-auto rounded-xl border border-slate-200 shadow-sm" tabindex="0" aria-label="Nota técnica maestra">
  <table class="w-full min-w-[960px] border-collapse text-sm">

    {{-- ── Fila 1: grupos ── --}}
    <thead>
      <tr>
        <th colspan="3"
            class="bg-[#0f172a] px-4 py-2.5 text-center text-[11px] font-bold uppercase tracking-widest text-white">
          Información base
        </th>
        <th colspan="4"
            class="border-x border-slate-600 bg-[#1e293b] px-4 py-2.5 text-center text-[11px] font-bold uppercase tracking-widest text-white">
          Cortes semanales (cantidades)
        </th>
        <th colspan="5"
            class="bg-[#0f172a] px-4 py-2.5 text-center text-[11px] font-bold uppercase tracking-widest text-white">
          Resumen y cumplimiento
        </th>
      </tr>

      {{-- ── Fila 2: columnas ── --}}
      <tr class="bg-[#1e293b] text-[11px] font-bold uppercase tracking-wide text-slate-300">
        <th class="px-3 py-2 text-left">CUPS</th>
        <th class="px-3 py-2 text-left">Descripción</th>
        <th class="px-3 py-2 text-right">Valor unit.</th>
        <th class="border-l border-slate-600 px-3 py-2 text-right">Mierc. sem 1</th>
        <th class="px-3 py-2 text-right">Mierc. sem 2</th>
        <th class="px-3 py-2 text-right">Mierc. sem 3</th>
        <th class="px-3 py-2 text-right">Mierc. sem 4</th>
        <th class="border-l border-slate-600 px-3 py-2 text-right text-[#60a5fa]">Cant. esp.</th>
        <th class="px-3 py-2 text-right text-[#60a5fa]">Cant. ejec.*</th>
        <th class="px-3 py-2 text-right">Tarifa total</th>
        <th class="px-3 py-2 text-right">Esp. mes ($)</th>
        <th class="px-3 py-2 text-center">% Ejec.</th>
      </tr>
    </thead>

    <tbody>
      @foreach (array_slice($filas, 4, 17, true) as $numero => $fila)
        @php
          $pct   = isset($fila['L']) ? (float)$fila['L'] * 100 : null;
          $esTot = $numero === 22;
        @endphp

        @if ($esTot)
        {{-- ── Fila totales ── --}}
        <tr class="bg-[#0f172a] text-white">
          <td colspan="3" class="px-3 py-3 text-left text-[11px] font-bold uppercase tracking-wide">
            Totales generales
          </td>
          <td class="border-l border-slate-600 px-3 py-3 text-right tabular-nums font-bold">
            {{ isset($fila['D']) ? number_format($fila['D'], 0, ',', '.') : '—' }}
          </td>
          <td class="px-3 py-3 text-right tabular-nums font-bold">
            {{ isset($fila['E']) ? number_format($fila['E'], 0, ',', '.') : '—' }}
          </td>
          <td class="px-3 py-3 text-right tabular-nums font-bold">
            {{ isset($fila['F']) ? number_format($fila['F'], 0, ',', '.') : '—' }}
          </td>
          <td class="px-3 py-3 text-right tabular-nums font-bold">
            {{ isset($fila['G']) ? number_format($fila['G'], 0, ',', '.') : '—' }}
          </td>
          <td class="border-l border-slate-600 px-3 py-3 text-right tabular-nums font-bold text-[#60a5fa]">
            {{ isset($fila['H']) ? number_format($fila['H'], 0, ',', '.') : '—' }}
          </td>
          <td class="px-3 py-3 text-right tabular-nums font-bold text-[#60a5fa]">
            {{ isset($fila['I']) ? number_format($fila['I'], 0, ',', '.') : '—' }}
          </td>
          <td class="px-3 py-3 text-right tabular-nums font-bold">
            $&nbsp;{{ isset($fila['J']) ? number_format($fila['J'], 0, ',', '.') : '—' }}
          </td>
          <td class="px-3 py-3 text-right tabular-nums font-bold text-slate-300">
            $&nbsp;{{ isset($fila['K']) ? number_format($fila['K'], 0, ',', '.') : '—' }}
          </td>
          <td class="px-3 py-3 text-center">
            @if($pct !== null)
              <span @class([
                'inline-block rounded px-2 py-0.5 text-xs font-bold tabular-nums',
                'bg-green-600 text-white'  => $pct >= 100,
                'bg-blue-600 text-white'   => $pct >= 80 && $pct < 100,
                'bg-red-600 text-white'    => $pct < 80,
              ])>{{ number_format($pct, 2, ',', '.') }}%</span>
            @endif
          </td>
        </tr>

        @else
        {{-- ── Fila normal ── --}}
        <tr class="border-b border-slate-100 bg-white hover:bg-slate-50">

          {{-- CUPS --}}
          <td class="px-3 py-2.5 font-mono text-sm font-medium text-blue-600">
            {{ $fila['A'] !== null ? (int)$fila['A'] : '—' }}
          </td>

          {{-- Descripción --}}
          <td class="px-3 py-2.5 text-slate-800">
            {{ $fila['B'] ?? '—' }}
          </td>

          {{-- Valor unit. --}}
          <td class="px-3 py-2.5 text-right tabular-nums text-slate-600">
            @isset($fila['C']) $&nbsp;{{ number_format($fila['C'], 0, ',', '.') }} @endisset
          </td>

          {{-- Cortes sem 1-4 --}}
          @foreach (['D','E','F','G'] as $col)
            <td @class(['px-3 py-2.5 text-right tabular-nums text-slate-700', 'border-l border-slate-100' => $col === 'D'])>
              @if(isset($fila[$col])){{ $fila[$col] == 0 ? '0' : number_format($fila[$col], 0, ',', '.') }}@else —@endif
            </td>
          @endforeach

          {{-- Cant. esp. --}}
          <td class="border-l border-slate-100 px-3 py-2.5 text-right tabular-nums font-medium text-blue-600">
            {{ isset($fila['H']) ? number_format($fila['H'], 0, ',', '.') : '—' }}
          </td>

          {{-- Cant. ejec. --}}
          <td class="px-3 py-2.5 text-right tabular-nums font-bold text-blue-800">
            {{ isset($fila['I']) ? number_format($fila['I'], 0, ',', '.') : '—' }}
          </td>

          {{-- Tarifa total --}}
          <td class="px-3 py-2.5 text-right tabular-nums text-slate-700">
            @isset($fila['J']) $&nbsp;{{ number_format($fila['J'], 0, ',', '.') }} @endisset
          </td>

          {{-- Esp. mes ($) --}}
          <td class="px-3 py-2.5 text-right tabular-nums text-slate-500">
            @isset($fila['K']) $&nbsp;{{ number_format($fila['K'], 0, ',', '.') }} @endisset
          </td>

          {{-- % Ejec. --}}
          <td class="px-3 py-2.5 text-center">
            @if($pct !== null)
              <span @class([
                'inline-block rounded px-2.5 py-0.5 text-xs font-bold tabular-nums',
                'bg-green-100 text-green-800'  => $pct >= 100,
                'bg-blue-100 text-blue-700'    => $pct >= 80 && $pct < 100,
                'bg-red-100 text-red-700'      => $pct < 80,
              ])>{{ number_format($pct, 0, ',', '.') }}%</span>
            @endif
          </td>

        </tr>
        @endif
      @endforeach
    </tbody>

  </table>
</div>

{{-- Nota al pie --}}
@isset($filas[24]['A'])
  <p class="mt-2 text-xs text-slate-500">{{ $filas[24]['A'] }}</p>
@endisset

@endsection
