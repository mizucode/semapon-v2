<?php

namespace App\Traits\Livewire\Concerns;

use App\Services\TenantContext;

trait StartsServiceOrders
{
    use ChecksPlanAccess;

    public function startOrder(TenantContext $tenantContext): void
    {
        abort_unless($tenantContext->isOwner() || $tenantContext->isAdmin(), 403);
        $store = $tenantContext->getStore();
        abort_unless($store?->isOperationalAccessAllowed(), 403);

        if (! $store->canCreateOrder()) {
            $this->notifyPlanLimit('orders', $store->getMonthlyOrderLimit());

            return;
        }

        $this->redirectRoute('orders.create', navigate: true);
    }
}
