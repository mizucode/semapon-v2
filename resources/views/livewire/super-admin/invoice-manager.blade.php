<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Invoice Langganan</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Terbitkan invoice manual, pantau jatuh tempo, cetak rincian tagihan, dan kelola status invoice.</p>
        </div>
        <x-button variant="primary" size="sm" icon="plus" wire:click="openCreateModal">
            Terbitkan Invoice
        </x-button>
    </div>

    <!-- Filters -->
    <x-card rounded="rounded-2xl">
        <div class="flex flex-col sm:flex-row gap-2.5 sm:gap-3">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nomor invoice atau nama toko..."
                    class="w-full pl-10 pr-10 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs sm:text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden placeholder:text-slate-400"
                />
                <span wire:loading wire:target="search,statusFilter" class="absolute right-3 top-1/2 -translate-y-1/2 text-primary-600">
                    <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                </span>
            </div>

            <select
                wire:model.live="statusFilter"
                class="w-full sm:w-48 rounded-xl border border-slate-200 px-3 py-2.5 sm:py-2 text-xs focus:border-primary-500 focus:outline-hidden text-slate-700"
            >
                <option value="">Semua Status</option>
                <option value="pending">Pending</option>
                <option value="paid">Paid</option>
                <option value="expired">Expired</option>
                <option value="cancelled">Cancelled</option>
                <option value="rejected">Rejected</option>
                <option value="refunded">Refunded</option>
            </select>
        </div>
    </x-card>

    <!-- Invoice List -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <!-- Desktop Table -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-2xs tracking-wider border-b border-slate-200/80">
                    <tr>
                        <th class="py-3 px-4">No. Invoice</th>
                        <th class="py-3 px-4">Toko & Paket</th>
                        <th class="py-3 px-4 text-right">Nominal</th>
                        <th class="py-3 px-4">Jatuh Tempo</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invoices as $inv)
                        @php
                            $badgeClass = match ($inv->status) {
                                'paid' => 'bg-emerald-100 text-emerald-700',
                                'pending' => 'bg-amber-100 text-amber-700',
                                'refunded' => 'bg-purple-100 text-purple-700',
                                'expired', 'cancelled', 'rejected' => 'bg-rose-100 text-rose-700',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3 px-4 font-mono font-semibold text-slate-900">{{ $inv->invoice_number }}</td>
                            <td class="py-3 px-4">
                                <span class="font-bold text-slate-800 block">{{ $inv->store?->name ?? '-' }}</span>
                                <span class="text-2xs text-slate-400">{{ $inv->plan_name_snapshot ?? $inv->plan?->name ?? '-' }} ({{ $inv->billing_cycle }})</span>
                            </td>
                            <td class="py-3 px-4 text-right font-bold text-slate-900 tabular-nums">
                                Rp {{ number_format((float) $inv->amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-slate-500 tabular-nums">
                                {{ $inv->due_at?->translatedFormat('d M Y') ?? $inv->created_at?->addDays(3)->translatedFormat('d M Y') }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-2xs font-bold uppercase {{ $badgeClass }}">{{ $inv->status }}</span>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <x-button size="sm" variant="outline" icon="printer" wire:click="viewInvoice('{{ $inv->id }}')">
                                        Detail
                                    </x-button>
                                    @if ($inv->status === 'pending')
                                        <x-button
                                            size="sm"
                                            variant="secondary"
                                            icon="clock"
                                            wire:click="markExpired('{{ $inv->id }}')"
                                            wire:confirm="Tandai invoice {{ $inv->invoice_number }} sebagai kedaluwarsa?"
                                        >
                                            Expired
                                        </x-button>
                                        <x-button size="sm" variant="danger" icon="x" wire:click="openCancelModal('{{ $inv->id }}')">
                                            Batal
                                        </x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 px-4 text-center text-xs text-slate-400">
                                Belum ada invoice langganan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Cards -->
        <div class="lg:hidden divide-y divide-slate-100">
            @forelse ($invoices as $inv)
                @php
                    $badgeClass = match ($inv->status) {
                        'paid' => 'bg-emerald-100 text-emerald-700',
                        'pending' => 'bg-amber-100 text-amber-700',
                        'refunded' => 'bg-purple-100 text-purple-700',
                        default => 'bg-rose-100 text-rose-700',
                    };
                @endphp
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-mono font-bold text-slate-900 text-xs">{{ $inv->invoice_number }}</p>
                            <p class="text-xs font-semibold text-slate-700">{{ $inv->store?->name ?? '-' }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-2xs font-bold uppercase {{ $badgeClass }}">{{ $inv->status }}</span>
                    </div>
                    <div class="flex justify-between text-xs tabular-nums">
                        <span class="text-slate-500">{{ $inv->plan_name_snapshot ?? $inv->plan?->name ?? '-' }} ({{ $inv->billing_cycle }})</span>
                        <span class="font-bold text-slate-900">Rp {{ number_format((float) $inv->amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex gap-2 pt-1">
                        <x-button size="sm" variant="outline" icon="printer" wire:click="viewInvoice('{{ $inv->id }}')" class="flex-1">Detail</x-button>
                        @if ($inv->status === 'pending')
                            <x-button size="sm" variant="danger" icon="x" wire:click="openCancelModal('{{ $inv->id }}')">Batal</x-button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-12 px-4 text-center text-xs text-slate-400">Belum ada invoice langganan.</div>
            @endforelse
        </div>

        @if ($invoices->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $invoices->links() }}</div>
        @endif
    </div>

    <!-- Create Manual Invoice Modal -->
    @if ($showCreateModal)
        <x-modal title="Terbitkan Invoice Manual" maxWidth="md" submit="createManualInvoice" close="$wire.closeCreateModal()">
            <div class="space-y-3 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Pilih Toko</label>
                    <select wire:model="createStoreId" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        @foreach ($stores as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Pilih Paket</label>
                    <select wire:model="createPlanId" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        @foreach ($plans as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} (Rp {{ number_format((float) $p->price_monthly, 0, ',', '.') }}/bln)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Siklus Tagihan</label>
                    <select wire:model="createBillingCycle" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        <option value="monthly">Bulanan</option>
                        <option value="yearly">Tahunan</option>
                    </select>
                </div>
            </div>
            <x-slot:footer>
                <x-button type="button" variant="outline" size="sm" wire:click="closeCreateModal">Batal</x-button>
                <x-button type="submit" variant="primary" size="sm" loading="createManualInvoice">Terbitkan</x-button>
            </x-slot:footer>
        </x-modal>
    @endif

    <!-- Printable Invoice Detail Modal -->
    @if ($showDetailModal && $selectedInvoice)
        <x-modal title="Invoice {{ $selectedInvoice->invoice_number }}" maxWidth="lg" close="$wire.closeDetailModal()">
            <div class="space-y-4 text-xs" id="printable-invoice">
                <div class="flex justify-between items-start border-b border-slate-200 pb-3">
                    <div>
                        <p class="text-sm font-bold text-slate-900">SEMAPON SaaS Billing</p>
                        <p class="text-slate-500">Tagihan Langganan Platform</p>
                    </div>
                    <div class="text-right tabular-nums">
                        <p class="font-mono font-bold text-slate-900">{{ $selectedInvoice->invoice_number }}</p>
                        <p class="uppercase font-bold text-2xs text-slate-600">Status: {{ $selectedInvoice->status }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 bg-slate-50 p-3 rounded-xl">
                    <div>
                        <p class="text-2xs text-slate-400 uppercase font-semibold">Ditagihkan Kepada</p>
                        <p class="font-bold text-slate-900">{{ $selectedInvoice->store?->name ?? '-' }}</p>
                        <p class="text-slate-600">{{ $selectedInvoice->store?->owner?->name ?? '-' }}</p>
                    </div>
                    <div class="text-right tabular-nums">
                        <p class="text-2xs text-slate-400 uppercase font-semibold">Tanggal</p>
                        <p>Terbit: {{ $selectedInvoice->created_at?->translatedFormat('d M Y') }}</p>
                        <p>Jatuh Tempo: {{ $selectedInvoice->due_at?->translatedFormat('d M Y') ?? '-' }}</p>
                    </div>
                </div>

                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 text-slate-500 text-2xs uppercase">
                            <tr>
                                <th class="py-2 px-3">Deskripsi</th>
                                <th class="py-2 px-3 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="border-t border-slate-100">
                                <td class="py-2.5 px-3">
                                    Paket {{ $selectedInvoice->plan_name_snapshot ?? $selectedInvoice->plan?->name ?? '-' }} ({{ $selectedInvoice->billing_cycle }})
                                </td>
                                <td class="py-2.5 px-3 text-right font-bold tabular-nums">
                                    Rp {{ number_format((float) $selectedInvoice->amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                @if ($selectedInvoice->status === 'refunded')
                    <div class="p-3 rounded-xl bg-purple-50 border border-purple-200 text-purple-900">
                        <p class="font-bold">Refund Diproses: Rp {{ number_format((float) $selectedInvoice->refunded_amount, 0, ',', '.') }}</p>
                        <p>Alasan: {{ $selectedInvoice->refund_reason }} {{ $selectedInvoice->refund_reference ? '(Ref: '.$selectedInvoice->refund_reference.')' : '' }}</p>
                    </div>
                @endif
            </div>

            <x-slot:footer>
                <x-button type="button" variant="outline" size="sm" icon="printer" onclick="window.print()">Cetak / PDF</x-button>
                <x-button type="button" variant="primary" size="sm" wire:click="closeDetailModal">Tutup</x-button>
            </x-slot:footer>
        </x-modal>
    @endif

    <!-- Cancel Invoice Modal -->
    @if ($showCancelModal)
        <x-modal title="Batalkan Invoice" maxWidth="md" submit="confirmCancel" close="$wire.closeCancelModal()">
            <div class="space-y-3 text-xs">
                <label class="block font-semibold text-slate-700">Alasan Pembatalan (Wajib)</label>
                <textarea wire:model="cancelReason" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"></textarea>
                @error('cancelReason') <p class="text-2xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <x-slot:footer>
                <x-button type="button" variant="outline" size="sm" wire:click="closeCancelModal">Tutup</x-button>
                <x-button type="submit" variant="danger" size="sm" loading="confirmCancel">Batalkan Invoice</x-button>
            </x-slot:footer>
        </x-modal>
    @endif
</div>
