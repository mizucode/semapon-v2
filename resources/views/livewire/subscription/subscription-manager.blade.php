<div class="space-y-4 sm:space-y-6">
    @php
        $midtransAvailable = app(\App\Services\MidtransService::class)->isConfigured();
    @endphp
    <x-plan-usage />
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        <div class="flex items-start sm:items-center gap-2.5 min-w-0">
            <a
                href="{{ route('menu') }}"
                wire:navigate
                class="lg:hidden inline-flex items-center justify-center w-9 h-9 -ml-1 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 active:bg-slate-200 transition-colors shrink-0 mt-0.5 sm:mt-0"
                aria-label="Kembali ke Menu"
            >
                <i data-lucide="arrow-left" class="w-5 h-5"></i>
            </a>
            <div class="min-w-0">
                <h1 class="text-lg sm:text-2xl font-bold text-slate-900 tracking-tight truncate">Paket & Langganan Toko</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Pilih paket langganan sesuai skala bisnis dan jumlah teknisi toko Anda.</p>
            </div>
        </div>

        <!-- Billing Cycle Switcher -->
        <div class="grid grid-cols-2 sm:inline-flex items-center p-1 bg-slate-100 rounded-lg border border-slate-200 w-full sm:w-auto shrink-0">
            <button
                type="button"
                wire:click="$set('billingCycle', 'monthly')"
                class="px-3 py-2 sm:py-1.5 rounded-md text-xs font-semibold transition-colors cursor-pointer {{ $billingCycle === 'monthly' ? 'bg-primary-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}"
            >
                Bulanan
            </button>
            <button
                type="button"
                wire:click="$set('billingCycle', 'yearly')"
                class="px-3 py-2 sm:py-1.5 rounded-md text-xs font-semibold transition-colors flex items-center justify-center gap-1.5 cursor-pointer {{ $billingCycle === 'yearly' ? 'bg-primary-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}"
            >
                <span>Tahunan</span>
            </button>
        </div>
    </div>

    <!-- Active Plan Status Banner -->
    <x-card rounded="rounded-lg">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 sm:gap-6">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="primary" size="sm">
                        Paket Aktif: {{ $freePlan ? 'Gratis' : ($store->getPlanModel()?->name ?? ucfirst($store->plan)) }}
                    </x-badge>
                    @if (! $freePlan && $store->getSubscriptionState() === 'trial')
                        <x-badge variant="warning" size="sm">
                            Masa Uji Coba Gratis
                        </x-badge>
                    @endif
                </div>

                <h2 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight">
                    {{ $store->name }}
                </h2>

                <p class="text-xs sm:text-sm text-slate-600 max-w-xl leading-relaxed">
                    @if ($freePlan)
                        Menu operasional tetap tersedia sesuai peran Anda. Kuota order baru adalah {{ $store->getMonthlyOrderLimit() ?? 'tanpa batas' }} per bulan.
                    @elseif ($store->getSubscriptionState() === 'trial')
                        Masa uji coba gratis Anda berlaku hingga <strong class="text-slate-900">{{ $store->trial_ends_at?->isoFormat('D MMMM Y') }}</strong>.
                    @elseif ($currentSubscription && $currentSubscription->ends_at)
                        Masa aktif langganan toko Anda berlaku sampai dengan <strong class="text-slate-900">{{ $currentSubscription->ends_at->isoFormat('D MMMM Y') }}</strong>.
                    @else
                        Akun aktif dan siap digunakan untuk mengelola perbaikan smartphone.
                    @endif
                </p>
            </div>

            <div class="flex items-center gap-3">
                <div class="px-4 py-3 rounded-lg bg-slate-50 border border-slate-200 text-center w-full md:w-auto md:min-w-36">
                    <span class="text-[11px] font-medium uppercase tracking-wider text-slate-500 block">Kapasitas Teknisi</span>
                    <span class="text-2xl font-bold text-slate-900 mt-0.5 block tabular-nums">
                        {{ $store->getTechnicianLimit() }}
                    </span>
                    <span class="text-[11px] text-slate-500">Akun Teknisi Aktif</span>
                </div>
            </div>
        </div>
    </x-card>

    <!-- Pricing Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">
        @foreach ($plans as $plan)
            @php
                $isCurrent = ($freePlan ? 'free' : $store->plan) === $plan->slug;
                $price = $billingCycle === 'yearly' ? $plan->price_yearly : $plan->price_monthly;
            @endphp

            <x-card
                rounded="rounded-lg"
                class="{{ $isCurrent ? 'border-primary-600! ring-1 ring-primary-600' : '' }}"
            >
                <div class="flex flex-col justify-between h-full space-y-6">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-base sm:text-lg font-bold text-slate-900">{{ $plan->name }}</h3>
                            @if ($isCurrent)
                                <x-badge variant="primary" size="sm">Paket Aktif</x-badge>
                            @endif
                        </div>

                        <div class="flex items-baseline gap-1 tabular-nums">
                            <span class="text-2xl sm:text-3xl font-extrabold text-slate-900">
                                Rp{{ number_format($price, 0, ',', '.') }}
                            </span>
                            <span class="text-xs text-slate-500">/ {{ $billingCycle === 'yearly' ? 'tahun' : 'bulan' }}</span>
                        </div>

                        <div class="pt-4 border-t border-slate-100 space-y-2.5 text-xs text-slate-600">
                            <x-plan-features :plan="$plan" />
                        </div>
                    </div>

                    <div>
                        @if ($isCurrent && $freePlan)
                            <x-button
                                type="button"
                                variant="secondary"
                                disabled
                                class="w-full"
                            >
                                Paket Sedang Digunakan
                            </x-button>
                        @elseif ($plan->slug === 'free')
                            <p class="text-center text-xs text-slate-500">Berlaku otomatis setelah masa aktif dan tenggang berakhir.</p>
                        @elseif (app(\App\Services\TenantContext::class)->isOwner())
                            <x-button
                                type="button"
                                variant="primary"
                                wire:click="selectPlan('{{ $plan->id }}')"
                                loading="selectPlan('{{ $plan->id }}')"
                                class="w-full"
                            >
                                {{ $isCurrent && $store->getSubscriptionState() === 'active' ? 'Perpanjang' : 'Pilih Paket' }} {{ $plan->name }}
                            </x-button>
                        @endif
                    </div>
                </div>
            </x-card>
        @endforeach
    </div>

    <!-- Invoice Billing History -->
    <x-card title="Riwayat Tagihan & Pembayaran Langganan" rounded="rounded-lg">
        <!-- Desktop Table -->
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-left text-xs tabular-nums">
                <thead class="bg-slate-50 text-slate-500 uppercase text-2xs tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">No. Invoice</th>
                        <th class="py-3 px-4">Paket Langganan</th>
                        <th class="py-3 px-4">Siklus</th>
                        <th class="py-3 px-4 text-right">Nominal</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Pembayaran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invoices as $inv)
                        @php
                            $statusVariant = match ($inv->status) {
                                'paid' => 'success',
                                'pending' => 'warning',
                                'cancelled', 'rejected', 'failed' => 'danger',
                                default => 'slate',
                            };
                            $statusLabel = $inv->payment_review ? 'Ditinjau admin' : match ($inv->status) {
                                'paid' => 'Lunas',
                                'pending' => 'Menunggu Bayar',
                                'cancelled' => 'Dibatalkan',
                                'expired' => 'Kedaluwarsa',
                                'rejected' => 'Ditolak',
                                'refunded' => (float) $inv->refunded_amount < (float) $inv->amount ? 'Refund sebagian' : 'Dikembalikan',
                                default => strtoupper($inv->status),
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-3 px-4 font-bold text-slate-900">#{{ $inv->invoice_number }}</td>
                            <td class="py-3 px-4 font-medium text-slate-700">{{ $inv->plan?->name ?? $inv->plan_name_snapshot }}</td>
                            <td class="py-3 px-4 capitalize text-slate-600">{{ $inv->billing_cycle }}</td>
                            <td class="py-3 px-4 text-right font-bold text-slate-900">Rp{{ number_format($inv->amount, 0, ',', '.') }}</td>
                            <td class="py-3 px-4 text-center">
                                <x-badge :variant="$statusVariant" size="sm">{{ $statusLabel }}</x-badge>
                            </td>
                            <td class="py-3 px-4 text-right text-slate-500">
                            @if (app(\App\Services\TenantContext::class)->isOwner() && $inv->status === 'pending' && ! $inv->payment_review && $midtransAvailable)
                                <div class="inline-flex items-center justify-end gap-2">
                                    @if ($inv->snap_token)
                                        <x-button size="sm" variant="secondary" wire:click="syncMidtransStatus('{{ $inv->id }}')" loading="syncMidtransStatus('{{ $inv->id }}')">
                                            Cek Status
                                        </x-button>
                                    @endif
                                    <x-button size="sm" wire:click="payWithMidtrans('{{ $inv->id }}')" loading="payWithMidtrans('{{ $inv->id }}')">
                                        Pilih Metode Pembayaran
                                    </x-button>
                                </div>
                            @else
                                {{ $inv->paid_at?->format('d/m/Y H:i') ?? '-' }}
                            @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-400 italic">
                                Belum ada riwayat tagihan berbayar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Invoice Cards -->
        <div class="sm:hidden divide-y divide-slate-100 tabular-nums">
            @forelse ($invoices as $inv)
                @php
                    $statusVariant = match ($inv->status) {
                        'paid' => 'success',
                        'pending' => 'warning',
                        'cancelled', 'rejected', 'failed' => 'danger',
                        default => 'slate',
                    };
                    $statusLabel = $inv->payment_review ? 'Ditinjau admin' : match ($inv->status) {
                        'paid' => 'Lunas',
                        'pending' => 'Menunggu',
                        'cancelled' => 'Dibatalkan',
                        'expired' => 'Kedaluwarsa',
                        'rejected' => 'Ditolak',
                        'refunded' => (float) $inv->refunded_amount < (float) $inv->amount ? 'Refund sebagian' : 'Dikembalikan',
                        default => strtoupper($inv->status),
                    };
                @endphp
                <div class="py-3 first:pt-0 last:pb-0 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-slate-900 truncate">#{{ $inv->invoice_number }}</span>
                        <x-badge :variant="$statusVariant" size="sm" class="shrink-0">{{ $statusLabel }}</x-badge>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-600">{{ $inv->plan?->name ?? $inv->plan_name_snapshot }} · <span class="capitalize">{{ $inv->billing_cycle }}</span></span>
                        <span class="font-bold text-slate-900">Rp{{ number_format($inv->amount, 0, ',', '.') }}</span>
                    </div>
                    @if (app(\App\Services\TenantContext::class)->isOwner() && $inv->status === 'pending' && ! $inv->payment_review && $midtransAvailable)
                        <div class="flex items-center gap-2 pt-1">
                            @if ($inv->snap_token)
                                <x-button size="sm" variant="secondary" wire:click="syncMidtransStatus('{{ $inv->id }}')" loading="syncMidtransStatus('{{ $inv->id }}')">
                                    Cek Status
                                </x-button>
                            @endif
                            <x-button size="sm" wire:click="payWithMidtrans('{{ $inv->id }}')" loading="payWithMidtrans('{{ $inv->id }}')">
                                Pilih Metode Pembayaran
                            </x-button>
                        </div>
                    @else
                        <p class="text-[11px] text-slate-400">{{ $inv->paid_at ? 'Dibayar ' . $inv->paid_at->format('d/m/Y H:i') : '-' }}</p>
                    @endif
                </div>
            @empty
                <p class="py-4 text-center text-xs text-slate-400 italic">Belum ada riwayat tagihan berbayar.</p>
            @endforelse
        </div>
    </x-card>

    <!-- Modal: Checkout / Payment Details -->
    @if ($showCheckoutModal && $selectedPlanForCheckout)
        <x-modal
            wire:key="modal-subscription-checkout"
            close="$wire.set('showCheckoutModal', false)"
            :title="'Upgrade ke Paket ' . $selectedPlanForCheckout->name"
            :subtitle="'Siklus: ' . ucfirst($billingCycle)"
            maxWidth="xl"
        >
            @if (!$activeInvoice)
                <p class="mb-3 text-xs text-slate-600">
                    @if ($store->plan === $selectedPlanForCheckout->slug && $store->subscription_ends_at?->isFuture())
                        Masa aktif diperpanjang dari akhir periode berjalan.
                    @else
                        Paket baru berlaku saat pembayaran terkonfirmasi. Sisa masa aktif paket berbeda tidak dialihkan.
                    @endif
                    Invoice baru membatalkan tagihan sebelumnya. Jika sudah membayar, cek status terlebih dahulu.
                </p>
                <div class="space-y-4 text-xs">
                    <div class="p-4 rounded-lg bg-slate-50 border border-slate-100 space-y-2 tabular-nums">
                        <div class="flex justify-between">
                            <span class="text-slate-600">Paket:</span>
                            <span class="font-bold text-slate-900">{{ $selectedPlanForCheckout->name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Periode:</span>
                            <span class="font-medium text-slate-800">{{ $billingCycle === 'yearly' ? '1 Tahun' : '1 Bulan' }}</span>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-slate-200 text-sm font-bold text-slate-900">
                            <span>Total Tagihan:</span>
                            <span>
                                Rp{{ number_format($billingCycle === 'yearly' ? $selectedPlanForCheckout->price_yearly : $selectedPlanForCheckout->price_monthly, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kode Promo / Voucher (Opsional)</label>
                        <input
                            type="text"
                            wire:model="promoCode"
                            placeholder="Masukkan kode promo jika ada..."
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs font-mono uppercase focus:border-primary-500 focus:outline-hidden"
                        />
                    </div>

                    @if ($midtransAvailable)
                        <p class="text-xs text-slate-500">Setelah invoice terbit, pilih metode pembayaran di Midtrans.</p>
                    @else
                        <p role="alert" class="text-xs text-amber-700">Pembayaran Midtrans belum tersedia. Hubungi admin.</p>
                    @endif
                </div>
            @else
                <!-- Step 2: Payment Instructions -->
                <div class="space-y-4 text-xs">
                    <div class="p-4 rounded-lg bg-primary-50 border border-primary-100 space-y-2 text-center tabular-nums">
                        <span class="text-xs uppercase tracking-wider text-primary-800 font-semibold block">Total Pembayaran</span>
                        <span class="text-2xl font-bold text-primary-950 block">
                            Rp{{ number_format($activeInvoice->amount, 0, ',', '.') }}
                        </span>
                        <span class="text-xs text-primary-700 block">No. Invoice: #{{ $activeInvoice->invoice_number }}</span>
                    </div>

                    <p class="text-center text-slate-600 leading-relaxed">
                        Paket aktif otomatis setelah pembayaran dikonfirmasi.
                    </p>
                </div>
            @endif

            <x-slot:footer>
                <x-button
                    type="button"
                    variant="secondary"
                    wire:click="$set('showCheckoutModal', false)"
                    class="w-full sm:w-auto"
                >
                    Tutup
                </x-button>
                @if ($midtransAvailable && !$activeInvoice)
                    <x-button
                        type="button"
                        variant="primary"
                        wire:click="generateInvoice"
                        loading="generateInvoice"
                        class="w-full sm:w-auto"
                    >
                        Terbitkan Invoice Pembayaran
                    </x-button>
                @elseif ($midtransAvailable)
                    <x-button
                        type="button"
                        variant="primary"
                        icon="credit-card"
                        wire:click="payWithMidtrans"
                        loading="payWithMidtrans"
                        class="w-full sm:w-auto"
                    >
                        Pilih Metode Pembayaran
                    </x-button>
                @endif
            </x-slot:footer>
        </x-modal>
    @endif

    @if ($midtransAvailable)
        @push('scripts')
            <script
                src="{{ app(\App\Services\MidtransService::class)->getSnapScriptUrl() }}"
                data-client-key="{{ config('services.midtrans.client_key') }}"
            ></script>
        @endpush
        <div
            x-data
            x-on:open-midtrans-snap.window="
                if (window.snap && $event.detail?.token) {
                    const invoiceId = $event.detail?.invoiceId ?? null;
                    window.snap.pay($event.detail.token, {
                        onSuccess: function () { $wire.syncMidtransStatus(invoiceId); },
                        onPending: function () { $wire.syncMidtransStatus(invoiceId); },
                        onError: function () { alert('Pembayaran Midtrans gagal diproses.'); }
                    });
                } else {
                    alert('Midtrans belum dimuat. Muat ulang halaman dan coba lagi.');
                }
            "
        ></div>
    @endif
</div>
