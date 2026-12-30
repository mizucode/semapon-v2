<div
    class="relative"
    x-data="{
        search: $wire.device_catalog_search,
        open: false,
        loading: false,
        failed: false,
        activeIndex: -1,
        results: [],
        revision: 0,
        timer: null,
        reset() {
            clearTimeout(this.timer);
            this.revision++;
            this.loading = false;
            this.failed = false;
            this.results = [];
            this.activeIndex = -1;
        },
        lookup(value) {
            this.reset();
            this.open = true;
            this.search = value;
            const query = value.trim();
            if (query.length < 2) return;
            const revision = this.revision;
            this.loading = true;
            this.timer = setTimeout(async () => {
                try {
                    const rows = await $wire.searchCatalog(query);
                    if (revision === this.revision) this.results = rows;
                } catch {
                    if (revision === this.revision) this.failed = true;
                } finally {
                    if (revision === this.revision) this.loading = false;
                }
            }, 300);
        },
        select(item) {
            this.reset();
            this.open = false;
            this.search = item.brand + ' ' + item.model_name;
            $wire.selectCatalogDevice(item.id);
        },
        clear() {
            this.reset();
            this.open = false;
            this.search = '';
            $wire.clearCatalogSelection();
        },
        destroy() { this.reset() }
    }"
    @click.outside="open = false; activeIndex = -1"
>
    <label class="block text-sm font-semibold text-slate-800 mb-2">
        Pencarian Cepat Katalog HP
    </label>

    <div class="relative">
        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
        <input
            :value="search"
            @focus="if (!results.length && !loading) lookup(search); else open = true"
            @input="lookup($event.target.value)"
            @keydown.arrow-down.prevent="if (results.length) { open = true; activeIndex = (activeIndex + 1) % results.length }"
            @keydown.arrow-up.prevent="if (results.length) { open = true; activeIndex = activeIndex <= 0 ? results.length - 1 : activeIndex - 1 }"
            @keydown.enter.prevent="if (open && activeIndex >= 0 && results[activeIndex]) { select(results[activeIndex]) }"
            @keydown.escape="open = false; activeIndex = -1"
            type="text"
            placeholder="Ketik model atau merek... contoh: iPhone 13, Redmi Note 12, Galaxy A54"
            class="block w-full pl-10 pr-36 py-3 text-sm rounded-lg border border-slate-200 bg-white text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
        >
        <div class="absolute right-3 top-1/2 -translate-y-1/2 flex items-center gap-1.5">
            <span
                x-show="$wire.selected_catalog_id && search === $wire.device_catalog_search"
                x-cloak
                class="inline-flex items-center gap-1 text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-full text-xs font-semibold"
            >
                <i data-lucide="check" class="w-3.5 h-3.5"></i> Terhubung
            </span>
            <button
                type="button"
                x-show="search && search.length > 0"
                x-cloak
                @click="clear()"
                title="Hapus pencarian"
                class="p-1 rounded-md text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>
    </div>


    <div
        x-show="open && search && search.trim().length >= 2"
        x-cloak
        class="absolute z-30 mt-1.5 w-full bg-white rounded-lg shadow-xl border border-slate-200 overflow-hidden"
    >
        <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto">
            <template x-for="(item, idx) in results" :key="item.id">
                <button
                    type="button"
                    @click="select(item)"
                    @mouseenter="activeIndex = idx"
                    class="w-full text-left px-4 py-2.5 transition flex items-center justify-between gap-3 group cursor-pointer"
                    :class="activeIndex === idx ? 'bg-primary-50/70' : 'hover:bg-slate-50'"
                >
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-slate-800 group-hover:text-primary-600 flex items-center gap-2">
                            <span class="text-2xs font-bold uppercase tracking-wider text-primary-600 bg-primary-50 px-1.5 py-0.5 rounded shrink-0" x-text="item.brand"></span>
                            <span class="truncate" x-text="item.model_name"></span>
                        </div>
                    </div>
                    <span
                        class="text-xs text-primary-600 font-medium transition-opacity flex items-center gap-1 shrink-0"
                        :class="activeIndex === idx ? 'opacity-100' : 'opacity-0 group-hover:opacity-100'"
                    >
                        Pilih <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </span>
                </button>
            </template>

            <div x-show="loading"><x-loading size="sm" text="Mencari perangkat..." /></div>
            <div x-show="failed" class="p-3 text-xs text-rose-600">Pencarian gagal. Silakan coba lagi.</div>
            <div x-show="!loading && !failed && results.length === 0" class="px-4 py-3 text-xs text-slate-500 text-center">
                Tidak ada di katalog referensi. Silakan isi form di bawah secara manual.
            </div>
        </div>

        <div x-show="results.length > 0" class="px-4 py-1.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-3xs text-slate-400">
            <span x-text="'Menampilkan ' + results.length + ' hasil'"></span>
            <span class="hidden sm:inline">Gunakan ↑ ↓ dan Enter untuk memilih</span>
        </div>
    </div>
</div>
