@props(['n', 'c' => 'w-5 h-5'])
{{-- Ícono Lucide en línea. Uso: <x-icono n="calendar-check" c="w-4 h-4" /> --}}
{!! \App\Support\Icono::svg($n, $c) !!}
