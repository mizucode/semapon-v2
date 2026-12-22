@props([
    'text' => '',
    'position' => 'top', // top, bottom
    'maxWidth' => 'max-w-xs',
])

@if(filled($text))
    <div
        x-data="{
            show: false,
            x: 0,
            y: 0,
            place: '{{ $position }}',
            open() {
                const rect = this.$refs.trigger.getBoundingClientRect();
                this.x = Math.min(Math.max(rect.left + (rect.width / 2), 140), window.innerWidth - 140);
                if (this.place === 'top' && rect.top < 72) {
                    this.place = 'bottom';
                }
                this.y = this.place === 'bottom' ? rect.bottom + 8 : rect.top - 8;
                this.show = true;
            },
            close() {
                this.show = false;
            }
        }"
        @mouseenter="open()"
        @mouseleave="close()"
        @focusin="open()"
        @focusout="close()"
        @scroll.window="close()"
        {{ $attributes->merge(['class' => 'relative block min-w-0']) }}
    >
        <div x-ref="trigger" class="min-w-0">
            {{ $slot }}
        </div>

        <template x-teleport="body">
            <div
                x-show="show"
                x-cloak
                x-transition:enter="transition ease-out duration-120"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-75"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                :style="`left: ${x}px; top: ${y}px; transform: translate(-50%, ${place === 'bottom' ? '0%' : '-100%'});`"
                class="fixed z-[100] pointer-events-none {{ $maxWidth }} w-max px-3 py-2 rounded-lg bg-slate-900 text-white text-xs font-normal leading-relaxed shadow-xl border border-slate-800/80 whitespace-normal break-words"
                role="tooltip"
            >
                {{ $text }}
            </div>
        </template>
    </div>
@else
    {{ $slot }}
@endif
