@props(['serie', 'titulo', 'id'])
{{-- Barras verticales de una sola serie. $serie: list<['etiqueta' => string, 'valor' => int, 'detalle' => string]>. --}}
@php
    $n = count($serie);
    $maximo = max(array_column($serie, 'valor') ?: [0]);
    $paso = max(1, (int) ceil($maximo / 4));
    $tope = max(4, $paso * 4);
    $ancho = 644 / max(1, $n);
    $barra = max(2, min(36, $ancho - 2)); // 2px de separación entre barras
    $y = fn ($v) => round(204 - 184 * $v / $tope, 2);
    $cadaCuanto = max(1, (int) ceil($n / 10)); // a lo sumo ~10 etiquetas en el eje
@endphp
<div class="overflow-x-auto">
  <svg viewBox="0 0 724 240" class="block w-full min-w-[31rem]" role="img" aria-labelledby="{{ $id }}-titulo">
    <title id="{{ $id }}-titulo">{{ $titulo }}</title>
    @for ($i = 0; $i <= 4; $i++)
      <line x1="58" x2="702" y1="{{ $y($paso * $i) }}" y2="{{ $y($paso * $i) }}" stroke="#e8edf4" />
      <text x="48" y="{{ $y($paso * $i) + 4 }}" text-anchor="end" fill="#475569" font-size="12">{{ n0($paso * $i) }}</text>
    @endfor
    @foreach ($serie as $i => $p)
      @php
        $x = 58 + $ancho * $i + ($ancho - $barra) / 2;
        $alto = 204 - $y($p['valor']);
        $r = min(4, $barra / 2, $alto);
      @endphp
      <g class="group">
        <title>{{ $p['detalle'] }}</title>
        <rect x="{{ 58 + $ancho * $i }}" y="20" width="{{ $ancho }}" height="184" fill="transparent" />
        @if ($p['valor'] > 0)
          {{-- Barra con esquinas redondeadas solo arriba, apoyada en la base --}}
          <path class="fill-[#4f65ff] group-hover:fill-[#3a4fd6]"
                d="M {{ $x }} 204 V {{ 204 - $alto + $r }} Q {{ $x }} {{ 204 - $alto }} {{ $x + $r }} {{ 204 - $alto }} H {{ $x + $barra - $r }} Q {{ $x + $barra }} {{ 204 - $alto }} {{ $x + $barra }} {{ 204 - $alto + $r }} V 204 Z" />
        @endif
        @if ($i % $cadaCuanto === 0)
          <text x="{{ $x + $barra / 2 }}" y="226" text-anchor="middle" fill="#475569" font-size="11">{{ $p['etiqueta'] }}</text>
        @endif
      </g>
    @endforeach
    <line x1="58" x2="702" y1="204" y2="204" stroke="#94a3b8" />
  </svg>
</div>
