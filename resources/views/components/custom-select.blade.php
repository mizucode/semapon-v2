@props([
    'options' => [],
    'header' => null,
    'placeholder' => 'Pilih...',
    'searchable' => false,
    'searchPlaceholder' => 'Cari atau ketik...',
    'allowCustom' => false,
])

@php
$wireDirective = $attributes->wire('model');
$wireModel = $wireDirective->value();
$isLive = $wireDirective->hasModifier('live');
$currentValue = $wireModel ? data_get($this, $wireModel) : null;
$normalizedOptions = [];
foreach ($options as $val => $text) {
    $normalizedOptions[] = [
        'value' => (string) $val,
        'label' => (string) $text,
    ];
}
$optionsJson = json_encode($normalizedOptions);
$currentLabel = array_key_exists((string) $currentValue, $options)
    ? $options[(string) $currentValue]
    : (($currentValue !== null && $currentValue !== '') ? $currentValue : $placeholder);
@endphp

<div
    x-data="{
        open: false,
        search: '',
        panelStyle: '',
        selected: $wire.entangle('{{ $wireModel }}'){{ $isLive ? '.live' : '' }},
        options: {{ $optionsJson }},
        allowCustom: {{ $allowCustom ? 'true' : 'false' }},
        positionPanel() {
            const rect = this.$refs.trigger?.getBoundingClientRect();
            if (!rect) return;
            const spaceBelow = window.innerHeight - rect.bottom - 16;
            const spaceAbove = rect.top - 16;
            const openUp = spaceBelow < 220 && spaceAbove > spaceBelow;
            const maxH = Math.min(340, Math.max(160, openUp ? spaceAbove : spaceBelow));
            if (openUp) {
                this.panelStyle = `left:${rect.left}px;width:${rect.width}px;bottom:${window.innerHeight - rect.top + 6}px;max-height:${maxH}px;`;
            } else {
                this.panelStyle = `left:${rect.left}px;width:${rect.width}px;top:${rect.bottom + 6}px;max-height:${maxH}px;`;
            }
        },
        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.positionPanel();
                this.$nextTick(() => this.$refs.searchInput?.focus({ preventScroll: true }));
            } else {
                this.search = '';
            }
        },
        get label() {
            const val = this.selected ?? '';
            const match = this.options.find(o => o.value == val);
            if (match) return match.label;
            return val !== '' ? val : @js($placeholder);
        },
        get hasSelection() {
            const val = this.selected ?? '';
            return val !== '';
        },
        get filteredOptions() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.options;
            return this.options.filter(o =>
                o.label.toLowerCase().includes(q) || o.value.toLowerCase().includes(q)
            );
        },
        get canUseCustom() {
            if (!this.allowCustom) return false;
            const q = this.search.trim();
            if (!q) return false;
            const lower = q.toLowerCase();
            return !this.options.some(o => o.label.toLowerCase() === lower || o.value.toLowerCase() === lower);
        },
        selectOption(val) {
            this.selected = val;
            this.open = false;
            this.search = '';
        }
    }"
    @click.outside="open = false; search = ''"
    @keydown.escape.window="open = false; search = ''"
    @resize.window="if (open) positionPanel()"
    @scroll.window.capture="if (open) positionPanel()"
    {{ $attributes->only('class')->merge(['class' => 'relative']) }}
>
    <button
        x-ref="trigger"
        type="button"
        @click="toggle()"
        class="w-full flex items-center justify-between px-4 py-3 rounded-lg border border-slate-200 bg-white text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all cursor-pointer shadow-2xs hover:border-slate-300"
    >
        <span class="truncate" :class="hasSelection ? 'text-slate-800' : 'text-slate-400'" x-text="label">{{ $currentLabel }}</span>
        <svg
            class="w-4 h-4 text-slate-400 shrink-0 ml-2 transition-transform duration-200"
            :class="{ 'rotate-180': open }"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
        >
            <path d="m6 9 6 6 6-6"/>
        </svg>
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="transform opacity-0 scale-95"
        x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
        :style="panelStyle"
        class="fixed bg-white rounded-lg shadow-xl border border-slate-200/80 z-[70] overflow-hidden flex flex-col"
    >
        @if($header)
            <div class="px-3.5 py-2 sm:py-1.5 text-[11px] sm:text-3xs font-bold text-slate-400 uppercase tracking-wider bg-white border-b border-slate-100 shrink-0">
                {{ $header }}
            </div>
        @endif

        @if($searchable)
            <div class="p-2 bg-white border-b border-slate-100 shrink-0">
                <div class="relative">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input
                        x-ref="searchInput"
                        x-model="search"
                        type="text"
                        placeholder="{{ $searchPlaceholder }}"
                        @keydown.enter.prevent="if (filteredOptions.length === 1) { selectOption(filteredOptions[0].value) } else if (canUseCustom) { selectOption(search.trim()) }"
                        class="w-full pl-8 pr-2.5 py-1.5 text-xs rounded-md border border-slate-200 bg-slate-50/70 text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
                    >
                </div>
            </div>
        @endif

        <div class="py-1 overflow-y-auto flex-1 min-h-0">
            <template x-for="opt in filteredOptions" :key="opt.value">
                <button
                    type="button"
                    @click="selectOption(opt.value)"
                    class="w-full flex items-center justify-between px-3.5 py-2.5 sm:py-2 text-sm sm:text-xs text-left transition-colors cursor-pointer"
                    :class="(selected ?? '') == opt.value ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-slate-700 hover:bg-slate-50'"
                >
                    <span class="truncate" x-text="opt.label"></span>
                    <svg
                        x-show="(selected ?? '') == opt.value"
                        class="w-4 h-4 text-primary-600 shrink-0 ml-2"
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </button>
            </template>

            <template x-if="canUseCustom">
                <button
                    type="button"
                    @click="selectOption(search.trim())"
                    class="w-full flex items-center gap-2 px-3.5 py-2.5 sm:py-2 text-sm sm:text-xs text-left text-primary-700 hover:bg-primary-50 font-medium transition-colors cursor-pointer border-t border-slate-100"
                >
                    <span class="truncate">Gunakan "<span x-text="search.trim()"></span>"</span>
                </button>
            </template>

            <template x-if="filteredOptions.length === 0 && !canUseCustom">
                <div class="px-3.5 py-3 text-xs text-slate-400 text-center">
                    Tidak ada pilihan yang cocok.
                </div>
            </template>
        </div>
    </div>
</div>

