@props([
    'text' => '',
    'delegated' => false,
    'position' => 'top', // top, bottom
    'maxWidth' => 'max-w-xs',
])

@if($delegated || filled($text))
    <div
        x-data="{
            show: false,
            x: 0,
            y: 0,
            place: '{{ $position }}',
            content: '',
            open(trigger = this.$refs.trigger) {
                this.content = trigger.dataset.tooltip || '';
                const rect = trigger.getBoundingClientRect();
                this.place = '{{ $position }}';
                this.x = Math.min(Math.max(rect.left + (rect.width / 2), 140), window.innerWidth - 140);
                if (this.place === 'top' && rect.top < 80) {
                    this.place = 'bottom';
                }
                this.y = this.place === 'bottom' ? rect.bottom + 10 : rect.top - 10;
                this.show = true;
            },
            showFor(element) {
                const trigger = element.closest('[data-tooltip]');
                if (trigger) this.open(trigger);
                else this.close();
            },
            close() {
                this.show = false;
            }
        }"
        @if($delegated)
            @mouseover="showFor($event.target)"
            @mouseleave="close()"
            @focusin="showFor($event.target)"
            @focusout="close()"
            @scroll.capture="close()"
        @else
            @mouseenter="open()"
            @mouseleave="close()"
            @focusin="open()"
            @focusout="close()"
        @endif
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
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                :data-placement="place"
                :style="`left: ${x}px; top: ${y}px; transform: translate(-50%, ${place === 'bottom' ? '0%' : '-100%'});`"
                class="app-tooltip {{ $maxWidth }}"
                role="tooltip"
            >
                @if($delegated)
                    <span x-text="content"></span>
                @else
                    <span>{{ $text }}</span>
                @endif
                <span class="app-tooltip-arrow" aria-hidden="true"></span>
            </div>
        </template>
    </div>
@else
    {{ $slot }}
@endif
