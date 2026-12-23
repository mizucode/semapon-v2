<?php

namespace App\Livewire\Tracking;

use App\Models\ServiceOrder;
use App\Services\TrackingTokenService;
use Illuminate\Http\Request;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.public-tracking')]
class PublicTracking extends Component
{
    public string $token = '';

    public ?ServiceOrder $order = null;

    public bool $isInvalid = false;

    public string $errorMessage = '';

    public function mount(string $token, TrackingTokenService $tokenService, Request $request): void
    {
        $this->token = trim($token);

        // Resolve order safely via token service
        $resolvedOrder = $tokenService->resolveOrder($this->token, $request->ip());

        // Support direct lookup by order_number (e.g. ORD-261119-AWKXBSQ7) or tracking_token
        if (! $resolvedOrder) {
            $resolvedOrder = ServiceOrder::withoutGlobalScopes()
                ->with(['store', 'customer', 'device', 'technician', 'items.orderPart.product', 'payments'])
                ->where('order_number', $this->token)
                ->orWhere('tracking_token', $this->token)
                ->first();
        }

        if (! $resolvedOrder) {
            $this->isInvalid = true;
            $this->errorMessage = 'Tautan pelacakan servis tidak valid atau sudah kedaluwarsa.';

            return;
        }

        $this->order = $resolvedOrder;
        $this->order->loadMissing(['technician', 'items.orderPart.product', 'payments', 'histories.user']);
    }

    public function render()
    {
        $store = $this->order?->store;

        return view('livewire.tracking.public-tracking', [
            'order' => $this->order,
            'store' => $store,
        ])->layout('components.layouts.public-tracking', [
            'title' => $this->order ? "Order #{$this->order->order_number}" : 'Lacak Status Servis',
            'storeName' => $store?->name ?? 'SEMAPON Servis HP',
            'storePhone' => $store?->phone ?? null,
            'storeLogo' => $store?->logo_path ?? null,
        ]);
    }
}
