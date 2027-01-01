<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Pembayaran & Laporan Penerimaan</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Pantau pembayaran Midtrans, penerimaan bersih bulan berjalan, dan proses refund.</p>
    </div>

    <!-- Monthly Revenue Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 tabular-nums">
        <x-stat-card
            label="Penerimaan Kotor Bulan Ini"
            :value="'Rp ' . number_format($revenue['gross'], 0, ',', '.')"
            icon="banknote"
            :description="$revenue['paid_count'] . ' transaksi terverifikasi'"
        />
        <x-stat-card
            label="Total Refund Bulan Ini"
            :value="'Rp ' . number_format($revenue['refunds'], 0, ',', '.')"
            valueClass="text-rose-600"
            icon="rotate-ccw"
            :description="$revenue['refunded_count'] . ' transaksi di-refund'"
        />
        <x-stat-card
            label="Penerimaan Bersih Bulan Ini"
            :value="'Rp ' . number_format($revenue['net'], 0, ',', '.')"
            valueClass="text-emerald-600"
            icon="trending-up"
            description="Pembayaran terverifikasi dikurangi refund"
        />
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
                <option value="pending">Menunggu Pembayaran</option>
                <option value="paid">Terverifikasi (Paid)</option>
                <option value="rejected">Ditolak</option>
                <option value="review">Perlu ditinjau</option>
                <option value="refunded">Refunded</option>
                <option value="all">Semua Status</option>
            </select>
        </div>
    </x-card>

    <!-- Payments List -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-2xs tracking-wider border-b border-slate-200/80">
                    <tr>
                        <th class="py-3 px-4">Invoice</th>
                        <th class="py-3 px-4">Toko & Paket</th>
                        <th class="py-3 px-4 text-right">Nominal</th>
                        <th class="py-3 px-4 text-center">Referensi</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($payments as $pay)
                        @php
                            $badgeClass = match ($pay->status) {
                                'paid' => 'bg-emerald-100 text-emerald-700',
                                'pending' => 'bg-amber-100 text-amber-700',
                                'refunded' => 'bg-purple-100 text-purple-700',
                                default => 'bg-rose-100 text-rose-700',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3 px-4">
                                <span class="font-mono font-bold text-slate-900 block">{{ $pay->invoice_number }}</span>
                                @if ($pay->payment_review || $pay->midtrans_status)
                                    <small class="block text-amber-800">{{ $pay->payment_review ? 'Tinjau · '. $pay->payment_review : 'Midtrans' }} · {{ $pay->midtrans_status }}</small>
                                @endif
                                <span class="text-2xs text-slate-400">{{ $pay->created_at?->translatedFormat('d M Y H:i') }}</span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-bold text-slate-800 block">{{ $pay->store?->name ?? '-' }}</span>
                                <span class="text-2xs text-slate-400">{{ $pay->plan_name_snapshot ?? $pay->plan?->name ?? '-' }} ({{ $pay->billing_cycle }})</span>
                            </td>
                            <td class="py-3 px-4 text-right font-bold text-slate-900 tabular-nums">
                                Rp {{ number_format((float) $pay->amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                {{ $pay->gateway_reference ?? '—' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-2xs font-bold uppercase {{ $badgeClass }}">{{ $pay->status }}</span>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($pay->gateway_name === 'midtrans' && ($pay->gateway_reference || $pay->payment_review))
                                        <x-button size="sm" variant="outline" wire:click="syncPayment('{{ $pay->id }}')" loading="syncPayment('{{ $pay->id }}')">Cek Midtrans</x-button>
                                    @elseif ($pay->status === 'paid')
                                        <x-button size="sm" variant="outline" icon="rotate-ccw" wire:click="openRefundModal('{{ $pay->id }}')">
                                            Refund
                                        </x-button>
                                    @else
                                        <span class="text-2xs text-slate-400">-</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 px-4 text-center text-xs text-slate-400">
                                Tidak ada data pembayaran pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Cards -->
        <div class="lg:hidden divide-y divide-slate-100">
            @forelse ($payments as $pay)
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-mono font-bold text-slate-900 text-xs">{{ $pay->invoice_number }}</p>
                            @if ($pay->payment_review || $pay->midtrans_status)
                                <small class="block text-amber-800">{{ $pay->payment_review ? 'Tinjau · '. $pay->payment_review : 'Midtrans' }} · {{ $pay->midtrans_status }}</small>
                            @endif
                            <p class="text-xs font-semibold text-slate-700">{{ $pay->store?->name ?? '-' }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-2xs font-bold uppercase bg-slate-100 text-slate-700">{{ $pay->status }}</span>
                    </div>
                    <p class="text-xs font-bold text-slate-900 tabular-nums">Rp {{ number_format((float) $pay->amount, 0, ',', '.') }}</p>
                    <div class="flex gap-2">
                        @if ($pay->gateway_name === 'midtrans' && ($pay->gateway_reference || $pay->payment_review))
                            <x-button size="sm" variant="outline" wire:click="syncPayment('{{ $pay->id }}')" loading="syncPayment('{{ $pay->id }}')">Cek Midtrans</x-button>
                        @elseif ($pay->status === 'paid')
                            <x-button size="sm" variant="outline" wire:click="openRefundModal('{{ $pay->id }}')" class="flex-1">Refund</x-button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-12 px-4 text-center text-xs text-slate-400">Tidak ada data pembayaran.</div>
            @endforelse
        </div>

        @if ($payments->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $payments->links() }}</div>
        @endif
    </div>

    <!-- Refund Modal -->
    @if ($showRefundModal)
        <x-modal title="Proses Refund Pembayaran" maxWidth="md" submit="confirmRefund" close="$wire.closeRefundModal()">
            <div class="space-y-3 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nominal Refund (Rp)</label>
                    <input type="number" min="1" wire:model="refundAmount" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    @error('refundAmount') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Referensi Transfer Refund (Opsional)</label>
                    <input type="text" wire:model="refundReference" placeholder="Contoh: TRF-REF-001" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Alasan Refund (Wajib)</label>
                    <textarea wire:model="refundReason" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"></textarea>
                    @error('refundReason') <p class="text-2xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <x-slot:footer>
                <x-button type="button" variant="outline" size="sm" wire:click="closeRefundModal">Batal</x-button>
                <x-button type="submit" variant="danger" size="sm" loading="confirmRefund">Proses Refund</x-button>
            </x-slot:footer>
        </x-modal>
    @endif
</div>
