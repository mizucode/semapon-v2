<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Manajemen Langganan</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Kelola masa trial, aktivasi/perpanjangan manual, perubahan paket, perpanjangan masa aktif, dan pembatalan langganan toko.</p>
    </div>

    <!-- Filters -->
    <x-card rounded="rounded-2xl">
        <div class="flex flex-col sm:flex-row gap-2.5 sm:gap-3">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari toko, slug, atau owner..."
                    class="w-full pl-10 pr-10 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs sm:text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden placeholder:text-slate-400"
                />
                <span wire:loading wire:target="search,planFilter,stateFilter" class="absolute right-3 top-1/2 -translate-y-1/2 text-primary-600">
                    <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                </span>
            </div>

            <div class="grid grid-cols-2 sm:flex items-center gap-2">
                <select
                    wire:model.live="planFilter"
                    class="w-full sm:w-auto rounded-xl border border-slate-200 px-3 py-2.5 sm:py-2 text-xs focus:border-primary-500 focus:outline-hidden text-slate-700"
                >
                    <option value="">Semua Paket</option>
                    @foreach ($plans as $planItem)
                        <option value="{{ $planItem->slug }}">{{ $planItem->name }}</option>
                    @endforeach
                </select>

                <select
                    wire:model.live="stateFilter"
                    class="w-full sm:w-auto rounded-xl border border-slate-200 px-3 py-2.5 sm:py-2 text-xs focus:border-primary-500 focus:outline-hidden text-slate-700"
                >
                    <option value="">Semua Status</option>
                    <option value="active">Langganan Aktif</option>
                    <option value="trial">Trial</option>
                    <option value="expired">Kedaluwarsa</option>
                    <option value="suspended">Ditangguhkan</option>
                </select>
            </div>
        </div>
    </x-card>

    <!-- Subscriptions Table & Mobile Cards -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <!-- Desktop Table -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-2xs tracking-wider border-b border-slate-200/80">
                    <tr>
                        <th class="py-3 px-4">Toko & Pemilik</th>
                        <th class="py-3 px-4 text-center">Paket</th>
                        <th class="py-3 px-4 text-center">Status Langganan</th>
                        <th class="py-3 px-4">Masa Trial / Aktif</th>
                        <th class="py-3 px-4 text-right">Aksi Langganan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($stores as $store)
                        @php
                            $state = $store->getSubscriptionState();
                            $badge = match ($state) {
                                'active' => ['label' => 'Aktif', 'class' => 'bg-emerald-100 text-emerald-700'],
                                'trial' => ['label' => 'Trial', 'class' => 'bg-sky-100 text-sky-700'],
                                'grace_period' => ['label' => 'Masa Tenggang', 'class' => 'bg-amber-100 text-amber-700'],
                                'expired' => ['label' => 'Kedaluwarsa', 'class' => 'bg-rose-100 text-rose-700'],
                                'suspended' => ['label' => 'Ditangguhkan', 'class' => 'bg-slate-200 text-slate-700'],
                                default => ['label' => $state, 'class' => 'bg-slate-100 text-slate-700'],
                            };
                            $latestSub = $latestSubscriptions[$store->id] ?? null;
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3 px-4">
                                <span class="font-bold text-slate-900 block">{{ $store->name }}</span>
                                <span class="text-2xs text-slate-400">{{ $store->owner?->name ?? '-' }} · /{{ $store->slug }}</span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-2xs font-bold uppercase bg-slate-100 text-slate-700">{{ $store->plan }}</span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-2xs font-bold {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                                @if ($latestSub && $latestSub->status === 'cancelled')
                                    <span class="block text-2xs text-rose-500 mt-0.5">Dibatalkan</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-600 tabular-nums">
                                @if ($store->subscription_ends_at)
                                    <span class="block">Aktif s/d {{ $store->subscription_ends_at->translatedFormat('d M Y') }}</span>
                                @endif
                                @if ($store->trial_ends_at)
                                    <span class="block text-2xs text-slate-400">Trial s/d {{ $store->trial_ends_at->translatedFormat('d M Y') }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <x-button size="sm" variant="primary" icon="zap" wire:click="openActionModal('{{ $store->id }}', 'activate')">
                                        Perpanjang
                                    </x-button>
                                    <x-button size="sm" variant="outline" icon="arrow-left-right" wire:click="openActionModal('{{ $store->id }}', 'change_plan')">
                                        Ubah Paket
                                    </x-button>
                                    <x-button size="sm" variant="outline" icon="calendar-plus" wire:click="openActionModal('{{ $store->id }}', 'extend')">
                                        +Hari
                                    </x-button>
                                    <x-button size="sm" variant="danger" icon="x-circle" wire:click="openActionModal('{{ $store->id }}', 'cancel')">
                                        Batalkan
                                    </x-button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-4 text-center text-xs text-slate-400">
                                Tidak ada data langganan toko.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Cards -->
        <div class="lg:hidden divide-y divide-slate-100">
            @forelse ($stores as $store)
                @php
                    $state = $store->getSubscriptionState();
                    $badge = match ($state) {
                        'active' => ['label' => 'Aktif', 'class' => 'bg-emerald-100 text-emerald-700'],
                        'trial' => ['label' => 'Trial', 'class' => 'bg-sky-100 text-sky-700'],
                        'grace_period' => ['label' => 'Masa Tenggang', 'class' => 'bg-amber-100 text-amber-700'],
                        'expired' => ['label' => 'Kedaluwarsa', 'class' => 'bg-rose-100 text-rose-700'],
                        'suspended' => ['label' => 'Ditangguhkan', 'class' => 'bg-slate-200 text-slate-700'],
                        default => ['label' => $state, 'class' => 'bg-slate-100 text-slate-700'],
                    };
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 text-sm truncate">{{ $store->name }}</p>
                            <p class="text-2xs text-slate-400 truncate">{{ $store->owner?->name ?? '-' }} · <span class="uppercase font-semibold">{{ $store->plan }}</span></p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-2xs font-bold shrink-0 {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                    </div>

                    <div class="text-2xs text-slate-600 tabular-nums">
                        @if ($store->subscription_ends_at)
                            <span>Langganan s/d {{ $store->subscription_ends_at->translatedFormat('d M Y') }}</span>
                        @elseif ($store->trial_ends_at)
                            <span>Trial s/d {{ $store->trial_ends_at->translatedFormat('d M Y') }}</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <x-button size="sm" variant="primary" icon="zap" wire:click="openActionModal('{{ $store->id }}', 'activate')" class="w-full">
                            Perpanjang
                        </x-button>
                        <x-button size="sm" variant="outline" icon="arrow-left-right" wire:click="openActionModal('{{ $store->id }}', 'change_plan')" class="w-full">
                            Ubah Paket
                        </x-button>
                        <x-button size="sm" variant="outline" icon="calendar-plus" wire:click="openActionModal('{{ $store->id }}', 'extend')" class="w-full">
                            +Hari
                        </x-button>
                        <x-button size="sm" variant="danger" icon="x-circle" wire:click="openActionModal('{{ $store->id }}', 'cancel')" class="w-full">
                            Batalkan
                        </x-button>
                    </div>
                </div>
            @empty
                <div class="py-12 px-4 text-center text-xs text-slate-400">
                    Tidak ada data langganan toko.
                </div>
            @endforelse
        </div>

        @if ($stores->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $stores->links() }}
            </div>
        @endif
    </div>

    <!-- Action Modal -->
    @if ($showActionModal && $targetStore)
        @php
            $modalTitle = match ($actionType) {
                'activate' => 'Aktifkan / Perpanjang Langganan',
                'change_plan' => 'Ubah Paket Toko',
                'extend' => 'Tambah Masa Aktif / Trial',
                default => 'Batalkan Langganan',
            };
        @endphp
        <x-modal
            title="{{ $modalTitle }}"
            subtitle="{{ $targetStore->name }} (Paket saat ini: {{ ucfirst($targetStore->plan) }})"
            maxWidth="md"
            submit="executeAction"
            close="$wire.closeActionModal()"
        >
            <div class="space-y-3 text-xs">
                @if (in_array($actionType, ['activate', 'change_plan'], true))
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Pilih Paket</label>
                        <select wire:model="selectedPlanId" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:outline-hidden">
                            @foreach ($plans as $planItem)
                                <option value="{{ $planItem->id }}">{{ $planItem->name }} (Rp {{ number_format((float) $planItem->price_monthly, 0, ',', '.') }}/bln)</option>
                            @endforeach
                        </select>
                        @error('selectedPlanId') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @endif

                @if ($actionType === 'activate')
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Siklus Tagihan</label>
                        <select wire:model="billingCycle" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:outline-hidden">
                            <option value="monthly">Bulanan (1 Bulan)</option>
                            <option value="yearly">Tahunan (1 Tahun)</option>
                        </select>
                    </div>
                @endif

                @if ($actionType === 'extend')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Target</label>
                            <select wire:model="extendTarget" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:outline-hidden">
                                <option value="subscription">Langganan</option>
                                <option value="trial">Trial</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Tambahan Hari</label>
                            <input type="number" min="1" max="365" wire:model="extendDays" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:outline-hidden" />
                            @error('extendDays') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">
                        Alasan / Catatan {{ $actionType === 'cancel' ? '(Wajib)' : '(Opsional)' }}
                    </label>
                    <textarea
                        wire:model="actionReason"
                        rows="3"
                        placeholder="Catatan untuk Log Aktivitas Superadmin..."
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:outline-hidden"
                    ></textarea>
                    @error('actionReason') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <x-slot:footer>
                <x-button type="button" variant="outline" size="sm" wire:click="closeActionModal">Batal</x-button>
                <x-button
                    type="submit"
                    :variant="$actionType === 'cancel' ? 'danger' : 'primary'"
                    size="sm"
                    loading="executeAction"
                >
                    Konfirmasi
                </x-button>
            </x-slot:footer>
        </x-modal>
    @endif
</div>
