{{-- Adaptado de TailAdmin Laravel, Copyright (c) 2025 TailAdmin, MIT. --}}
@props(['title', 'value', 'icon' => 'clipboard-list'])
<div {{ $attributes->class('rounded-2xl border border-gray-200 bg-white p-5 md:p-6') }}>
    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gray-100 text-primary">
        <x-icono :n="$icon" c="w-6 h-6" />
    </div>
    <div class="mt-4">
        <p class="text-sm text-gray-600">{{ $title }}</p>
        <p class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ $value }}</p>
    </div>
</div>
