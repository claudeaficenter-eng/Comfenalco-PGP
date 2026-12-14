@props(['columnas', 'cupo', 'fueraHabil'])
@php
    $base = 224;
    $tope = max(4, (int) ceil(max($cupo, max(array_column($columnas, 'valor') ?: [0])) / 4) * 4);
    $y = fn ($valor) => round($base - 200 * $valor / $tope, 2);
    $puntos = [];
    foreach ($columnas as $i => $col) {
        $puntos[] = $col + ['x' => round(58 + 644 * $i / max(1, count($columnas) - 1), 2), 'y' => $y($col['valor'])];
    }
    $trazo = static function (array $serie): string {
        $d = '';
        foreach ($serie as $i => $punto) {
            if ($i === 0) {
                $d = "M {$punto['x']} {$punto['y']}";
            } else {
                $anterior = $serie[$i - 1];
                $medio = ($anterior['x'] + $punto['x']) / 2;
                $d .= " C $medio {$anterior['y']} $medio {$punto['y']} {$punto['x']} {$punto['y']}";
            }
        }
        return $d;
    };
    $hastaHoy = array_values(array_filter($puntos, fn ($p) => ! $p['futuro']));
    $futuros = array_values(array_filter($puntos, fn ($p) => $p['futuro']));
    $linea = $trazo($hastaHoy);
    $proyeccion = $futuros ? $trazo([...array_slice($hastaHoy, -1), ...$futuros]) : '';
    $marcas = $puntos ? array_unique([0, (int) floor(count($puntos) / 4), (int) floor(count($puntos) / 2), (int) floor(count($puntos) * 3 / 4), count($puntos) - 1]) : [];
@endphp
@if ($puntos)
<div class="overflow-x-auto">
    <svg viewBox="0 0 724 260" class="block w-full min-w-[31rem]" role="group" aria-labelledby="citas-diarias-titulo">
        <title id="citas-diarias-titulo">Citas sin cancelar por día hábil y cupo diario</title>
        <defs>
            <linearGradient id="citas-diarias-relleno" x2="0%" y2="100%">
                <stop offset="0%" stop-color="#4f65ff" stop-opacity=".28" />
                <stop offset="100%" stop-color="#4f65ff" stop-opacity=".02" />
            </linearGradient>
        </defs>
        @for ($marca = 0; $marca <= 4; $marca++)
            @php
                $valor = $tope * $marca / 4;
            @endphp
            <line x1="58" x2="702" y1="{{ $y($valor) }}" y2="{{ $y($valor) }}" stroke="#e8edf4" />
            <text x="48" y="{{ $y($valor) + 4 }}" text-anchor="end" fill="#475569" font-size="12">{{ n0($valor) }}</text>
        @endfor
        @if ($linea)
            <path d="{{ $linea }} L {{ end($hastaHoy)['x'] }} {{ $base }} H {{ $hastaHoy[0]['x'] }} Z" fill="url(#citas-diarias-relleno)" />
            <path d="{{ $linea }}" fill="none" stroke="#465fff" stroke-width="2.5" />
        @endif
        @if ($proyeccion)
            <path d="{{ $proyeccion }}" fill="none" stroke="#7890ff" stroke-width="2" stroke-dasharray="5 5" />
        @endif
        @if ($cupo > 0)
            <line x1="58" x2="702" y1="{{ $y($cupo) }}" y2="{{ $y($cupo) }}" stroke="#475569" stroke-dasharray="5 4" />
        @endif
        @foreach ($puntos as $punto)
            @php
                $descripcion = $punto['etiqueta'].': '.n0($punto['valor']).' citas sin cancelar'.($punto['futuro'] ? ' · fecha futura' : '');
                $color = match ($punto['color']) { 'bg-error' => '#dc2626', 'bg-warning' => '#b45309', default => '#465fff' };
            @endphp
            <circle cx="{{ $punto['x'] }}" cy="{{ $punto['y'] }}" r="4" fill="{{ $color }}" opacity="{{ $punto['futuro'] ? '.45' : '1' }}" />
            <circle cx="{{ $punto['x'] }}" cy="{{ $punto['y'] }}" r="10" fill="transparent" tabindex="0" aria-label="{{ $descripcion }}">
                <title>{{ $descripcion }}</title>
            </circle>
        @endforeach
        @foreach ($marcas as $indice)
            <text x="{{ $puntos[$indice]['x'] }}" y="248" text-anchor="middle" fill="#475569" font-size="11">{{ $puntos[$indice]['etiqueta'] }}</text>
        @endforeach
    </svg>
</div>
@else
    <p class="text-sm text-slate-600">El período seleccionado no tiene días hábiles.</p>
@endif
<p class="text-sm text-slate-600">
    Cupo diario: {{ n0(round($cupo)) }} citas. La línea azul discontinua indica fechas futuras.
    @if ($fueraHabil) Hay {{ n0($fueraHabil) }} citas en días no hábiles fuera de la gráfica. @endif
</p>
