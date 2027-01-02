<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Kelola Toko</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Cari, pantau detail paket, kuota teknisi, catatan internal, dan status operasional toko pelanggan.</p>
        </div>
    </div>

    <!-- Filters -->
    <x-card rounded="rounded-2xl">
        <div class="flex flex-col sm:flex-row gap-2.5 sm:gap-3">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama toko, slug, email toko, atau nama/email owner..."
                    class="w-full pl-10 pr-10 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs sm:text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden placeholder:text-slate-400"
                />
                <span wire:loading wire:target="search,planFilter,statusFilter" class="absolute right-3 top-1/2 -translate-y-1/2 text-primary-600">
                    <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                </span>
            </div>

            <div class="grid grid-cols-2 sm:flex items-center gap-2">
                <select
                    wire:model.live="planFilter"
                    class="w-full sm:w-auto rounded-xl border border-slate-200 px-3 py-2.5 sm:py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden text-slate-700"
                >
                    <option value="">Semua Paket</option>
                    @foreach ($plans as $slug => $planItem)
                        <option value="{{ $slug }}">{{ $planItem->name }}</option>
                    @endforeach
                </select>

                <select
                    wire:model.live="statusFilter"
                    class="w-full sm:w-auto rounded-xl border border-slate-200 px-3 py-2.5 sm:py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden text-slate-700"
                >
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="suspended">Ditangguhkan</option>
                </select>
            </div>
        </div>
    </x-card>

    <!-- Store List -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <!-- Desktop Table -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-2xs tracking-wider border-b border-slate-200/80">
                    <tr>
                        <th class="py-3 px-4">Toko</th>
                        <th class="py-3 px-4">Pemilik</th>
                        <th class="py-3 px-4 text-center">Paket & Kuota</th>
                        <th class="py-3 px-4">Masa Aktif</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($stores as $store)
                        @php
                            $planObj = $plans[$store->plan] ?? null;
                            $maxTech = $planObj ? $planObj->max_technicians : $store->getTechnicianLimit();
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3 px-4">
                                <span class="font-bold text-slate-900 block">{{ $store->name }}</span>
                                <span class="text-2xs text-slate-400 font-mono">/{{ $store->slug }}</span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-semibold text-slate-800 block">{{ $store->owner?->name ?? '-' }}</span>
                                <span class="text-2xs text-slate-400">{{ $store->owner?->email ?? '-' }}</span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-2xs font-bold uppercase bg-slate-100 text-slate-700">{{ $store->plan }}</span>
                                <span class="block text-2xs text-slate-400 mt-1 tabular-nums">{{ $store->technicians_count }}/{{ $maxTech }} teknisi · {{ $store->memberships_count }} akun</span>
                            </td>
                            <td class="py-3 px-4 text-slate-600 tabular-nums">
                                @if ($store->subscription_ends_at)
                                    <span>Langganan s/d {{ $store->subscription_ends_at->translatedFormat('d M Y') }}</span>
                                @elseif ($store->trial_ends_at)
                                    <span>Trial s/d {{ $store->trial_ends_at->translatedFormat('d M Y') }}</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if ($store->status === 'suspended')
                                    <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-rose-100 text-rose-700">Ditangguhkan</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-emerald-100 text-emerald-700">Aktif</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <x-button size="sm" variant="outline" icon="eye" wire:click="viewStore('{{ $store->id }}')" loading="viewStore('{{ $store->id }}')">
                                        Detail
                                    </x-button>
                                    @if ($store->status === 'suspended')
                                        <x-button size="sm" variant="success" icon="check-circle" wire:click="openStatusModal('{{ $store->id }}', 'reactivate')">
                                            Aktifkan
                                        </x-button>
                                    @else
                                        <x-button size="sm" variant="danger" icon="slash" wire:click="openStatusModal('{{ $store->id }}', 'suspend')">
                                            Suspend
                                        </x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 px-4 text-center text-xs text-slate-400">
                                Tidak ada toko yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Cards -->
        <div class="md:hidden divide-y divide-slate-100">
            @forelse ($stores as $store)
                @php
                    $planObj = $plans[$store->plan] ?? null;
                    $maxTech = $planObj ? $planObj->max_technicians : $store->getTechnicianLimit();
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 text-sm truncate">{{ $store->name }}</p>
                            <p class="text-2xs text-slate-400 font-mono truncate">/{{ $store->slug }}</p>
                        </div>
                        @if ($store->status === 'suspended')
                            <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-rose-100 text-rose-700 shrink-0">Ditangguhkan</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-emerald-100 text-emerald-700 shrink-0">Aktif</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50 rounded-xl p-2.5">
                        <div class="min-w-0">
                            <span class="text-2xs text-slate-400 block">Pemilik</span>
                            <span class="font-semibold text-slate-800 truncate block">{{ $store->owner?->name ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-2xs text-slate-400 block">Paket & Teknisi</span>
                            <span class="font-semibold text-slate-700 uppercase">{{ $store->plan }}</span>
                            <span class="text-2xs text-slate-500">({{ $store->technicians_count }}/{{ $maxTech }})</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <x-button size="sm" variant="outline" icon="eye" wire:click="viewStore('{{ $store->id }}')" loading="viewStore('{{ $store->id }}')" class="w-full">
                            Detail
                        </x-button>
                        @if ($store->status === 'suspended')
                            <x-button size="sm" variant="success" icon="check-circle" wire:click="openStatusModal('{{ $store->id }}', 'reactivate')" class="w-full">
                                Aktifkan
                            </x-button>
                        @else
                            <x-button size="sm" variant="danger" icon="slash" wire:click="openStatusModal('{{ $store->id }}', 'suspend')" class="w-full">
                                Suspend
                            </x-button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-12 px-4 text-center text-xs text-slate-400">
                    Tidak ada toko yang sesuai dengan filter.
                </div>
            @endforelse
        </div>

        @if ($stores->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $stores->links() }}
            </div>
        @endif
    </div>

    <!-- Store Detail Modal -->
    @if ($showDetailModal && $selectedStore)
        <x-modal
            title="{{ $selectedStore->name }}"
            subtitle="/{{ $selectedStore->slug }} · Terdaftar {{ $selectedStore->created_at?->translatedFormat('d M Y') }}"
            maxWidth="2xl"
            close="$wire.closeDetailModal()"
        >
            <div class="space-y-4 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 space-y-1">
                        <p class="text-2xs uppercase tracking-wider text-slate-400 font-semibold">Pemilik Toko</p>
                        <p class="font-bold text-slate-900">{{ $selectedStore->owner?->name ?? '-' }}</p>
                        <p class="text-slate-600">{{ $selectedStore->owner?->email ?? '-' }}</p>
                        <p class="text-slate-500">{{ $selectedStore->display_phone ?: ($selectedStore->owner?->display_phone ?: '-') }}</p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 space-y-1">
                        <p class="text-2xs uppercase tracking-wider text-slate-400 font-semibold">Paket & Kuota</p>
                        <p class="font-bold text-slate-900 uppercase">{{ $selectedStore->plan }}</p>
                        <p class="text-slate-600 tabular-nums">Teknisi: {{ $selectedStore->technicians_count }} · Akun: {{ $selectedStore->memberships_count }} · Order: {{ number_format($selectedStoreOrdersCount) }}</p>
                        <p class="text-slate-500 tabular-nums">
                            @if ($selectedStore->subscription_ends_at)
                                Aktif s/d {{ $selectedStore->subscription_ends_at->translatedFormat('d M Y') }}
                            @elseif ($selectedStore->trial_ends_at)
                                Trial s/d {{ $selectedStore->trial_ends_at->translatedFormat('d M Y') }}
                            @else
                                Belum ada tanggal masa aktif
                            @endif
                        </p>
                    </div>
                </div>

                @if ($selectedStore->status === 'suspended' && $selectedStore->getSetting('suspension_reason'))
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800">
                        <p class="font-semibold">Alasan Penangguhan:</p>
                        <p class="mt-0.5">{{ $selectedStore->getSetting('suspension_reason') }}</p>
                    </div>
                @endif

                <!-- Internal Notes -->
                <div class="space-y-2">
                    <label for="internal-notes" class="block font-semibold text-slate-700">Catatan Internal Superadmin</label>
                    <textarea
                        id="internal-notes"
                        wire:model="internalNotes"
                        rows="3"
                        placeholder="Catatan internal tim platform (tidak terlihat oleh toko)..."
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
                    ></textarea>
                    @error('internalNotes')
                        <p class="text-2xs text-rose-600">{{ $message }}</p>
                    @enderror
                    <div class="flex justify-end">
                        <x-button size="sm" variant="primary" wire:click="saveInternalNotes" loading="saveInternalNotes">
                            Simpan Catatan
                        </x-button>
                    </div>
                </div>

                <!-- Payment History -->
                <div class="space-y-2">
                    <p class="font-semibold text-slate-700">Riwayat Pembayaran Langganan (Terbaru)</p>
                    @if ($selectedStorePayments->isEmpty())
                        <p class="text-slate-400 py-3 text-center bg-slate-50 rounded-xl">Belum ada riwayat invoice langganan.</p>
                    @else
                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-slate-500 text-2xs uppercase">
                                    <tr>
                                        <th class="py-2 px-3">Invoice</th>
                                        <th class="py-2 px-3">Paket</th>
                                        <th class="py-2 px-3 text-right">Nominal</th>
                                        <th class="py-2 px-3 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($selectedStorePayments as $pay)
                                        <tr>
                                            <td class="py-2 px-3 font-mono text-2xs">{{ $pay->invoice_number }}</td>
                                            <td class="py-2 px-3">{{ $pay->plan?->name ?? '-' }} ({{ $pay->billing_cycle }})</td>
                                            <td class="py-2 px-3 text-right tabular-nums">Rp {{ number_format((float) $pay->amount, 0, ',', '.') }}</td>
                                            <td class="py-2 px-3 text-center uppercase text-2xs font-semibold">{{ $pay->status }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <x-slot:footer>
                <x-button variant="outline" size="sm" wire:click="closeDetailModal">Tutup</x-button>
            </x-slot:footer>
        </x-modal>
    @endif

    <!-- Suspend / Reactivate Confirmation Modal -->
    @if ($showStatusModal && $statusTargetStore)
        <x-modal
            title="{{ $statusAction === 'reactivate' ? 'Aktifkan Kembali Toko' : 'Tangguhkan Toko' }}"
            subtitle="{{ $statusTargetStore->name }} (/{{ $statusTargetStore->slug }})"
            maxWidth="md"
            submit="confirmStatusChange"
            close="$wire.closeStatusModal()"
        >
            <div class="space-y-3 text-xs">
                @if ($statusAction === 'suspend')
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800">
                        Owner, admin, dan teknisi toko ini tidak akan dapat mengakses operasional toko selama ditangguhkan.
                    </div>
                @else
                    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800">
                        Akses operasional untuk toko ini akan dipulihkan kembali.
                    </div>
                @endif

                <div>
                    <label for="store-status-reason" class="block font-semibold text-slate-700 mb-1">
                        Alasan (Wajib)
                    </label>
                    <textarea
                        id="store-status-reason"
                        wire:model="statusReason"
                        rows="3"
                        placeholder="Tuliskan alasan tindakan ini untuk dicatat di Log Aktivitas..."
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
                    ></textarea>
                    @error('statusReason')
                        <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <x-slot:footer>
                <x-button type="button" variant="outline" size="sm" wire:click="closeStatusModal">Batal</x-button>
                <x-button
                    type="submit"
                    :variant="$statusAction === 'reactivate' ? 'success' : 'danger'"
                    size="sm"
                    loading="confirmStatusChange"
                >
                    {{ $statusAction === 'reactivate' ? 'Ya, Aktifkan Toko' : 'Ya, Tangguhkan Toko' }}
                </x-button>
            </x-slot:footer>
        </x-modal>
    @endif
</div>
