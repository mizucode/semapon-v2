@props([
    'title' => 'Masuk ke SEMAPON',
    'subtitle' => null,
])

<x-layouts.base :title="$title . ' — SEMAPON'">
    <x-auth-panel>
        {{ $slot }}
    </x-auth-panel>
</x-layouts.base>
