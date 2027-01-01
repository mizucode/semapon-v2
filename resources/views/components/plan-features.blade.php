@props(['plan'])
@php
    $features = \App\Services\PlanAccess::forPlan($plan);
@endphp
<ul class="space-y-2 text-xs text-slate-600">
    @foreach (['Order per bulan' => $plan->max_orders_monthly, 'Teknisi aktif' => $plan->max_technicians] as $label => $limit)
        <li class="flex justify-between gap-2">{{ $label }} <strong>{{ $limit ?? 'Tanpa batas' }}</strong></li>
    @endforeach
    @foreach (\App\Services\PlanAccess::LIMITS as $key => $label)
        <li class="flex justify-between gap-2">{{ $label }} <strong>{{ $features[$key] ?? 'Tanpa batas' }}</strong></li>
    @endforeach
    @foreach (\App\Services\PlanAccess::FLAGS as $key => $label)
        @if ($features[$key] && ($key !== 'full_excel' || $features['excel'] !== 0))
            <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-emerald-600"></i>{{ $label }}</li>
        @endif
    @endforeach
</ul>
