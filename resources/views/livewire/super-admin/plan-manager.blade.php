<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Paket & Harga</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Kelola paket langganan, harga bulanan/tahunan, kuota teknisi, kuota order, dan pengarsipan paket.</p>
        </div>

        <div class="flex items-center gap-2">
            <select
                wire:model.live="statusFilter"
                class="rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden text-slate-700"
            >
                <option value="active">Paket Aktif</option>
                <option value="archived">Diarsipkan</option>
                <option value="all">Semua Paket</option>
            </select>
            <x-button variant="primary" size="sm" icon="plus" wire:click="openCreateModal">
                Tambah Paket
            </x-button>
        </div>
    </div>

    <!-- Plans Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse ($plans as $plan)
            @php
                $storeCount = (int) ($storeCounts[$plan->slug] ?? 0);
            @endphp
            <x-card rounded="rounded-2xl" class="flex flex-col justify-between {{ $plan->isArchived() ? 'opacity-75 bg-slate-50/70' : '' }}">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-bold text-slate-900">{{ $plan->name }}</h3>
                                @if ($plan->is_recommended)
                                    <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-primary-100 text-primary-700">Rekomendasi</span>
                                @endif
                            </div>
                            <p class="text-2xs text-slate-400 font-mono">slug: {{ $plan->slug }}</p>
                        </div>
                        @if ($plan->isArchived())
                            <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-slate-200 text-slate-600">Arsip</span>
                        @elseif ($plan->is_active)
                            <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-emerald-100 text-emerald-700">Aktif</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-amber-100 text-amber-700">Nonaktif</span>
                        @endif
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 space-y-1 tabular-nums">
                        <div class="flex items-baseline justify-between">
                            <span class="text-xs text-slate-500">Bulanan</span>
                            <span class="text-base font-extrabold text-slate-900">Rp {{ number_format((float) $plan->price_monthly, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-baseline justify-between">
                            <span class="text-xs text-slate-500">Tahunan</span>
                            <span class="text-sm font-bold text-slate-700">Rp {{ number_format((float) $plan->price_yearly, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="space-y-1.5 text-xs text-slate-600 tabular-nums">
                        <div class="flex justify-between">
                            <span>Maks. Teknisi</span>
                            <strong class="text-slate-900">{{ $plan->max_technicians }} orang</strong>
                        </div>
                        <div class="flex justify-between">
                            <span>Maks. Order / Bulan</span>
                            <strong class="text-slate-900">{{ $plan->max_orders_monthly !== null ? number_format($plan->max_orders_monthly) . ' order' : 'Tanpa batas' }}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span>Masa Trial Default</span>
                            <strong class="text-slate-900">{{ $plan->trial_days ?? 14 }} hari</strong>
                        </div>
                        <div class="flex justify-between">
                            <span>Toko Pengguna Paket</span>
                            <strong class="text-slate-900">{{ $storeCount }} toko</strong>
                        </div>
                    </div>
                </div>

                <div class="pt-4 mt-4 border-t border-slate-100 flex items-center gap-2">
                    <x-button size="sm" variant="outline" icon="pencil" wire:click="editPlan('{{ $plan->id }}')" class="flex-1">
                        Edit
                    </x-button>
                    @if ($plan->slug !== 'free')
                    <x-button
                        size="sm"
                        :variant="$plan->isArchived() ? 'success' : 'secondary'"
                        :icon="$plan->isArchived() ? 'archive-restore' : 'archive'"
                        wire:click="toggleArchive('{{ $plan->id }}')"
                        wire:confirm="{{ $plan->isArchived() ? 'Aktifkan kembali paket ini?' : 'Arsipkan paket ini? Toko lama tetap mempertahankan hak paketnya.' }}"
                        loading="toggleArchive('{{ $plan->id }}')"
                    >
                        {{ $plan->isArchived() ? 'Pulihkan' : 'Arsipkan' }}
                    </x-button>
                    @endif
                </div>
            </x-card>
        @empty
            <div class="col-span-full py-12 text-center text-xs text-slate-400 bg-white rounded-2xl border border-slate-200/80">
                Belum ada paket pada filter ini.
            </div>
        @endforelse
    </div>

    <!-- Create / Edit Plan Modal -->
    @if ($showModal)
        <x-modal
            title="{{ $editingPlanId ? 'Edit Paket Langganan' : 'Tambah Paket Baru' }}"
            maxWidth="2xl"
            submit="savePlan"
            close="$wire.closeModal()"
        >
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Paket</label>
                    <input type="text" wire:model="name" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:outline-hidden" />
                    @error('name') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Slug</label>
                    <input type="text" wire:model="slug" @readonly($editingPlanId) placeholder="Otomatis dari nama jika kosong" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono focus:border-primary-500 focus:outline-hidden" />
                    @error('slug') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Harga Bulanan (Rp)</label>
                    <input type="number" min="0" wire:model="price_monthly" @disabled($slug === 'free') class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:outline-hidden" />
                    @error('price_monthly') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Harga Tahunan (Rp)</label>
                    <input type="number" min="0" wire:model="price_yearly" @disabled($slug === 'free') class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:outline-hidden" />
                    @error('price_yearly') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Maksimal Teknisi</label>
                    <input type="number" min="0" wire:model="max_technicians" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:outline-hidden" />
                    @error('max_technicians') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Maks. Order / Bulan</label>
                    <input type="number" min="0" wire:model="max_orders_monthly" placeholder="Kosongkan = tanpa batas" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:outline-hidden" />
                    @error('max_orders_monthly') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Masa Trial (Hari)</label>
                    <input type="number" min="0" wire:model="trial_days" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:outline-hidden" />
                    @error('trial_days') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Urutan Tampil</label>
                    <input type="number" min="0" wire:model="sort_order" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:outline-hidden" />
                    @error('sort_order') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2 flex flex-wrap items-center gap-4 pt-1">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" @disabled($slug === 'free') class="rounded border-slate-300 text-primary-600 focus:ring-primary-500" />
                        <span class="font-medium text-slate-700">Paket Aktif</span>
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="is_recommended" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500" />
                        <span class="font-medium text-slate-700">Tandai sebagai Rekomendasi</span>
                    </label>
                </div>
            </div>

            <div class="mt-5 space-y-3 border-t border-slate-200 pt-4">
                <h3 class="font-bold text-sm text-slate-800">Kuota penggunaan</h3>
                <p class="text-xs text-slate-500">Kosong berarti tanpa batas. Isi 0 untuk menonaktifkan, kecuali rentang laporan minimal 1 hari. Kedua batas bukti berlaku bersamaan. Semua ekspor Excel berbagi kuota bulanan.</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach (\App\Services\PlanAccess::LIMITS as $key => $label)
                        <label class="text-xs font-medium text-slate-700">{{ $label }}
                            <input type="number" min="{{ $key === 'report_days' ? 1 : 0 }}" wire:model="features.{{ $key }}" placeholder="Tanpa batas" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                            @error('features.'.$key) <span class="text-rose-600">{{ $message }}</span> @enderror
                        </label>
                    @endforeach
                </div>
                <h3 class="font-bold text-sm text-slate-800">Akses fitur</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach (\App\Services\PlanAccess::FLAGS as $key => $label)
                        <label class="flex items-center gap-2 text-xs text-slate-700">
                            <input type="checkbox" wire:model="features.{{ $key }}" class="rounded border-slate-300 text-primary-600" /> {{ $label }}
                        </label>
                    @endforeach
                </div>
                <p class="text-xs text-slate-500">Perubahan berlaku untuk seluruh toko pengguna paket ini. Data lama tetap tersedia.</p>
            </div>
            <x-slot:footer>
                <x-button type="button" variant="outline" size="sm" wire:click="closeModal">Batal</x-button>
                <x-button type="submit" variant="primary" size="sm" loading="savePlan">Simpan Paket</x-button>
            </x-slot:footer>
        </x-modal>
    @endif
</div>
