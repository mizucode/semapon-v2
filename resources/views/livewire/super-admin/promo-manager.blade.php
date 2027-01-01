<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Promo & Voucher</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Kelola kode voucher diskon nominal/persen, bonus trial, masa berlaku, dan batas kuota penggunaan.</p>
        </div>
        <x-button variant="primary" size="sm" icon="plus" wire:click="openCreateModal">
            Tambah Promo
        </x-button>
    </div>

    <x-card rounded="rounded-2xl">
        <div class="relative">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari kode atau nama promo..."
                class="w-full pl-10 pr-10 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs sm:text-sm focus:border-primary-500 focus:outline-hidden"
            />
            <span wire:loading wire:target="search" class="absolute right-3 top-1/2 -translate-y-1/2 text-primary-600">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
            </span>
        </div>
    </x-card>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-2xs tracking-wider border-b border-slate-200/80">
                    <tr>
                        <th class="py-3 px-4">Kode & Nama</th>
                        <th class="py-3 px-4">Diskon / Bonus</th>
                        <th class="py-3 px-4 text-center">Kuota</th>
                        <th class="py-3 px-4">Masa Berlaku</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($promos as $promo)
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-3 px-4">
                                <span class="font-mono font-bold text-slate-900 block">{{ $promo->code }}</span>
                                <span class="text-2xs text-slate-500">{{ $promo->name }}</span>
                            </td>
                            <td class="py-3 px-4 tabular-nums">
                                <span class="font-semibold text-slate-800">
                                    {{ $promo->discount_type === 'fixed' ? 'Rp ' . number_format((float) $promo->discount_value, 0, ',', '.') : ((float) $promo->discount_value) . '%' }}
                                </span>
                                @if ($promo->bonus_trial_days > 0)
                                    <span class="block text-2xs text-sky-600">+{{ $promo->bonus_trial_days }} hari trial</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center tabular-nums">
                                {{ $promo->used_count }} / {{ $promo->usage_limit ?? '∞' }}
                            </td>
                            <td class="py-3 px-4 text-slate-500 tabular-nums">
                                {{ $promo->starts_at?->translatedFormat('d M Y') ?? 'Sekarang' }} – {{ $promo->ends_at?->translatedFormat('d M Y') ?? 'Tanpa batas' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-2xs font-bold {{ $promo->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $promo->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex gap-1.5">
                                    <x-button size="sm" variant="outline" icon="pencil" wire:click="editPromo('{{ $promo->id }}')">Edit</x-button>
                                    <x-button size="sm" variant="secondary" wire:click="toggleActive('{{ $promo->id }}')">
                                        {{ $promo->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </x-button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 px-4 text-center text-xs text-slate-400">Belum ada promo atau voucher.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="md:hidden divide-y divide-slate-100">
            @forelse ($promos as $promo)
                <div class="p-4 space-y-2">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="font-mono font-bold text-slate-900 text-xs">{{ $promo->code }}</p>
                            <p class="text-xs text-slate-600">{{ $promo->name }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-2xs font-bold {{ $promo->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                            {{ $promo->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-700 tabular-nums">
                        Diskon: {{ $promo->discount_type === 'fixed' ? 'Rp ' . number_format((float) $promo->discount_value, 0, ',', '.') : ((float) $promo->discount_value) . '%' }}
                        · Terpakai: {{ $promo->used_count }}/{{ $promo->usage_limit ?? '∞' }}
                    </p>
                    <div class="flex gap-2">
                        <x-button size="sm" variant="outline" wire:click="editPromo('{{ $promo->id }}')" class="flex-1">Edit</x-button>
                        <x-button size="sm" variant="secondary" wire:click="toggleActive('{{ $promo->id }}')" class="flex-1">
                            {{ $promo->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </x-button>
                    </div>
                </div>
            @empty
                <div class="py-12 px-4 text-center text-xs text-slate-400">Belum ada promo atau voucher.</div>
            @endforelse
        </div>

        @if ($promos->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $promos->links() }}</div>
        @endif
    </div>

    @if ($showModal)
        <x-modal title="{{ $editingPromoId ? 'Edit Promo' : 'Tambah Promo Baru' }}" maxWidth="lg" submit="savePromo" close="$wire.closeModal()">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kode Voucher</label>
                    <input type="text" wire:model="code" placeholder="HEMAT20" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono uppercase" />
                    @error('code') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Promo</label>
                    <input type="text" wire:model="name" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    @error('name') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tipe Diskon</label>
                    <select wire:model="discount_type" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        <option value="percent">Persentase (%)</option>
                        <option value="fixed">Nominal Tetap (Rp)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nilai Diskon</label>
                    <input type="number" min="0" wire:model="discount_value" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    @error('discount_value') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Maksimal Diskon (Rp, opsional)</label>
                    <input type="number" min="0" wire:model="max_discount" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Bonus Hari Trial</label>
                    <input type="number" min="0" wire:model="bonus_trial_days" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Batas Kuota (opsional)</label>
                    <input type="number" min="1" wire:model="usage_limit" placeholder="Kosong = tanpa batas" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Target Paket (opsional)</label>
                    <select wire:model="target_plan_slug" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        <option value="">Semua Paket</option>
                        @foreach ($plans as $p)
                            <option value="{{ $p->slug }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Berlaku Mulai</label>
                    <input type="date" wire:model="starts_at" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Berakhir Pada</label>
                    <input type="date" wire:model="ends_at" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    @error('ends_at') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-primary-600" />
                        <span class="font-medium text-slate-700">Promo Aktif</span>
                    </label>
                </div>
            </div>
            <x-slot:footer>
                <x-button type="button" variant="outline" size="sm" wire:click="closeModal">Batal</x-button>
                <x-button type="submit" variant="primary" size="sm" loading="savePromo">Simpan Promo</x-button>
            </x-slot:footer>
        </x-modal>
    @endif
</div>
