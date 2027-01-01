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
    <x-card rounded="rounded-lg">
        <div class="space-y-3">
            <div class="flex items-center justify-between text-xs font-semibold">
                <h2 class="text-slate-900">Pemakaian paket {{ $shop->getPlanModel()?->name ?? ucfirst($shop->plan) }}</h2>
                <a class="text-primary-600 hover:text-primary-700" href="{{ route('subscriptions.index') }}" wire:navigate>Lihat paket</a>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                @foreach ($usage as $label => [$feature, $used, $limit])
                    @php
                        $percent = $limit === null ? 0 : ($limit === 0 ? 100 : min(100, round(100 * $used / $limit)));
                    @endphp
                    <div class="space-y-2">
                        <div class="flex flex-wrap justify-between gap-1 text-xs text-slate-600">
                            @if ($limit !== null && $used >= $limit)
                                <x-plan-lock :feature="$feature" :limit="$limit">{{ $label }}</x-plan-lock>
                            @else
                                {{ $label }}
                            @endif
                            <strong class="text-slate-900 tabular-nums">{{ $used }} / {{ $limit ?? '∞' }}</strong>
                        </div>
                        <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full {{ $percent >= 100 ? 'bg-rose-500' : ($percent >= 80 ? 'bg-amber-500' : 'bg-primary-600') }}" style="width: {{ $percent }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </x-card>
@endif
