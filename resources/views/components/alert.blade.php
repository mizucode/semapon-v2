@props([
    'variant' => 'info', // danger, warning, info, success
    'icon' => null,
    'actionLabel' => null,
    'actionUrl' => null,
    'rounded' => 'rounded-lg',
])

@php
$variantClasses = [
    'danger' => 'bg-rose-600 text-white',
    'warning' => 'bg-amber-500 text-white',
    'info' => 'bg-blue-600 text-white',
    'success' => 'bg-emerald-600 text-white',
][$variant] ?? 'bg-blue-600 text-white';

$actionClasses = [
    'danger' => 'text-rose-600 hover:bg-rose-50',
    'warning' => 'text-amber-600 hover:bg-amber-50',
    'info' => 'text-blue-600 hover:bg-blue-50',
    'success' => 'text-emerald-600 hover:bg-emerald-50',
][$variant] ?? 'text-blue-600 hover:bg-blue-50';

$defaultIcons = [
    'danger' => 'alert-triangle',
    'warning' => 'package-x',
    'info' => 'info',
    'success' => 'check-circle-2',
];

$displayIcon = $icon ?? ($defaultIcons[$variant] ?? 'info');
@endphp

<div {{ $attributes->merge(['class' => "flex items-center justify-between gap-3 p-3.5 sm:p-4 {$variantClasses} {$rounded} shadow-xs"]) }}>
    <div class="flex items-center gap-2.5 sm:gap-3 flex-1 min-w-0">
        @if($displayIcon)
            <div class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center shrink-0">
                <i data-lucide="{{ $displayIcon }}" class="w-4 h-4 text-white"></i>
            </div>
        @endif
        <div class="text-xs font-medium leading-relaxed">
            {{ $slot }}
        </div>
    </div>

    @if($actionLabel && $actionUrl)
        <x-button
            href="{{ $actionUrl }}"
            variant="ghost"
            size="sm"
            class="shrink-0 bg-white {{ $actionClasses }} font-bold shadow-xs whitespace-nowrap"
        >
            {{ $actionLabel }}
        </x-button>
    @elseif(isset($action))
        <div class="shrink-0">
            {{ $action }}
        </div>
    @endif
</div>
