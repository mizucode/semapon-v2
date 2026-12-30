@props([
    'show' => null,
    'close' => null,
    'title' => null,
    'subtitle' => null,
    'maxWidth' => 'xl',
    'submit' => null,
    'bodyClass' => '',
    'escapeCondition' => null,
])

@php
    $maxWidthClass = [
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
    ][$maxWidth] ?? 'max-w-xl';

    $escapeAction = $close
        ? ($escapeCondition ? "if ({$escapeCondition}) { {$close} }" : $close)
        : null;
@endphp

<div
    @if (!$attributes->has('x-data')) x-data @endif
    @if ($show) x-show="{{ $show }}" x-cloak @endif
    @if ($escapeAction) @keydown.escape.window="{{ $escapeAction }}" @endif
    role="dialog"
    aria-modal="true"
    {{ $attributes->merge(['class' => 'fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs']) }}
    @if ($close) @click.self="{{ $close }}" @endif
>
    <div class="relative w-full {{ $maxWidthClass }} max-h-[90vh] flex flex-col bg-white rounded-lg shadow-2xl border border-slate-200 overflow-hidden">
        @if (isset($header) || $title)
            <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-slate-100 bg-white flex items-center justify-between gap-3 shrink-0">
                @if (isset($header))
                    <div class="min-w-0 flex-1">
                        {{ $header }}
                    </div>
                @else
                    <div class="min-w-0">
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 leading-snug truncate">{{ $title }}</h3>
                        @if ($subtitle)
                            <p class="text-xs text-slate-500 mt-0.5">{{ $subtitle }}</p>
                        @endif
                    </div>
                @endif

                @if ($close)
                    <button
                        type="button"
                        @click="{{ $close }}"
                        aria-label="Tutup"
                        class="p-1.5 -mr-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer shrink-0"
                    >
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                @endif
            </div>
        @endif

        @if ($submit)
            <form wire:submit="{{ $submit }}" class="flex flex-col flex-1 min-h-0">
                <div class="p-4 sm:p-6 overflow-y-auto flex-1 min-h-0 overscroll-contain space-y-4 {{ $bodyClass }}">
                    {{ $slot }}
                </div>

                @if (isset($footer))
                    <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-t border-slate-100 bg-white flex flex-col-reverse sm:flex-row sm:justify-end gap-2 shrink-0">
                        {{ $footer }}
                    </div>
                @endif
            </form>
        @else
            <div class="p-4 sm:p-6 overflow-y-auto flex-1 min-h-0 overscroll-contain space-y-4 {{ $bodyClass }}">
                {{ $slot }}
            </div>

            @if (isset($footer))
                <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-t border-slate-100 bg-white flex flex-col-reverse sm:flex-row sm:justify-end gap-2 shrink-0">
                    {{ $footer }}
                </div>
            @endif
        @endif
    </div>
</div>
