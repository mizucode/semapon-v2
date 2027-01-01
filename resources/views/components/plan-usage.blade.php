@php
    $context = app(\App\Services\TenantContext::class);
    $shop = $context->getStore();
@endphp
@if ($shop && $context->isOwner())
    @php
        $limits = \App\Services\PlanAccess::forStore($shop);
        $usage = [
            'Order bulan ini' => ['orders', $shop->monthlyOrdersCount(), $shop->getMonthlyOrderLimit()],
            'Produk aktif' => ['products', \App\Services\PlanAccess::activeCatalogCount($shop, 'products'), $limits['products']],
            'Jasa aktif' => ['services', \App\Services\PlanAccess::activeCatalogCount($shop, 'services'), $limits['services']],
            'Teknisi aktif' => ['technicians', $shop->activeTechniciansCount(), $shop->getTechnicianLimit()],
            'Excel bulan ini' => ['excel', \App\Services\PlanAccess::exportsUsed($shop), $limits['excel']],
        ];
    @endphp
    @php
        $planName = $shop->getPlanModel()?->name ?? ucfirst($shop->plan);
    @endphp
    <x-card
        :title="'Pemakaian paket '.$planName"
        subtitle="Ringkasan kuota dan batas penggunaan paket toko Anda"
        rounded="rounded-lg"
    >
        <x-slot:action>
            <x-button
                href="{{ route('subscriptions.index') }}"
                wire:navigate
                variant="outline"
                size="sm"
                iconRight="chevron-right"
            >
                Lihat Paket
            </x-button>
        </x-slot:action>

        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
            @foreach ($usage as $label => [$feature, $used, $limit])
                @php
                    $percent = $limit === null ? 0 : ($limit === 0 ? 100 : min(100, round(100 * $used / $limit)));
                    $barColor = $percent >= 100 ? 'bg-rose-500' : ($percent >= 80 ? 'bg-amber-500' : 'bg-primary-600');
                @endphp
                <div class="rounded-lg border border-slate-100 bg-slate-50/70 p-3 space-y-2">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="text-slate-600 truncate">
                            @if ($limit !== null && $used >= $limit)
                                <x-plan-lock :feature="$feature" :limit="$limit">{{ $label }}</x-plan-lock>
                            @else
                                {{ $label }}
                            @endif
                        </span>
                        <span class="font-semibold text-slate-900 tabular-nums whitespace-nowrap shrink-0">
                            {{ $used }} <span class="font-normal text-slate-400">/ {{ $limit ?? '∞' }}</span>
                        </span>
                    </div>
                    <div class="h-1.5 rounded-full bg-slate-200/80 overflow-hidden">
                        <div class="h-full rounded-full {{ $barColor }} transition-all" style="width: {{ $percent }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-card>
@endif
