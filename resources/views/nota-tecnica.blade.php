@extends('layouts.app', ['activo' => 'nota-tecnica'])
@section('titulo', 'Nota técnica maestra')
@section('estado-datos')
<p class="text-sm text-slate-600">Agosto de 2026 · Copia de la hoja «Nota Tecnica» de nota_tecnica_2026_08_corregida.xlsx</p>
@endsection
@section('contenido')
<section class="min-w-0 rounded-xl bg-white p-4">
  <h2 class="font-bold">Ejecución registrada en la maestra</h2>
  <div class="mt-3 overflow-x-auto" tabindex="0" aria-label="Tabla de la nota técnica de agosto">
    <table class="w-full text-sm">
      <thead class="bg-slate-100"><tr>
        @foreach ($filas[4] as $titulo)<th scope="col" class="px-3 py-2 text-left">{{ $titulo }}</th>@endforeach
      </tr></thead>
      <tbody>
        @foreach (array_slice($filas, 4, 18, true) as $numero => $fila)
          <tr @class(['border-b', 'font-bold bg-slate-100' => $numero === 22])>
            @foreach ($filas[4] as $col => $titulo)
              @php $valor = $fila[$col] ?? null; @endphp
              <td class="px-3 py-2 tabular-nums" title="Nota Tecnica!{{ $col }}{{ $numero }}">
                @if ($valor === null)—@elseif ($col === 'L'){{ number_format($valor * 100, 2, ',', '.') }}%@elseif (is_numeric($valor) && $col !== 'A'){{ number_format($valor, in_array($col, ['C','J','K']) ? 3 : 0, ',', '.') }}@else{{ $valor }}@endif
              </td>
            @endforeach
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <p class="mt-3 text-sm">{{ $filas[24]['A'] }}</p>
</section>
<section class="rounded-xl bg-white p-4 text-sm">
  <h2 class="font-bold">Cómo comprobar el Resumen</h2>
  <p class="mt-2">La tabla reproduce los valores guardados en A4:L22. El porcentaje total del archivo divide la tarifa total entre el valor esperado del mes. El guion indica una celda vacía.</p>
  <p class="mt-2">El Resumen global usa los 15 CUPS configurados, con 12.687 citas esperadas. La maestra incluye además terapias alternativas (890214, 16) y ABA (142, 676), para un total de 13.379. El Resumen aplica los cupos base de agosto al mes seleccionado.</p>
  <p class="mt-2">Para la ejecución operativa, el Resumen consulta CIT_CITA en GCI por fecha de cita (CITFECHA), identificador de servicio (CITCUPSQX) y entidad Comfenalco Valle EPS en GE_TERCEROS. Divide las citas sin cancelar (excluye CITESTADO = 1) entre el cupo seleccionado. Cuenta pacientes distintos mediante CITPACIENTE.</p>
  <p class="mt-2">La capacidad incluye todas las entidades de las jornadas seleccionadas. Los espacios proceden de CIT_HORARIOS y CIT_HORARIOSDET, los bloqueos de CIT_BLOQUEOHORA y la ocupación de las citas sin cancelar en CIT_CITA.</p>
</section>
@endsection
