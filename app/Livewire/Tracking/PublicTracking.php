<?php

namespace App\Livewire\Tracking;

use App\Models\ServiceOrder;
use App\Services\TrackingTokenService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.public-tracking')]
class PublicTracking extends Component
{
    #[Locked]
    public string $token = '';

    #[Locked]
    public bool $isVerified = false;

    protected ?ServiceOrder $order = null;

    public string $phoneVerification = '';

    #[Locked]
    public string $verificationError = '';

    public function mount(string $token, TrackingTokenService $tokenService, Request $request): void
    {
        $this->token = trim($token);
        $this->order = $tokenService->resolveOrder($this->token, $request->ip());
    }

    public function hydrate(): void
    {
        $this->order = app(TrackingTokenService::class)->resolveOrder($this->token);
    }

    public function verifyPhone(Request $request): void
    {
        if (! $this->order) {
            return;
        }

        $this->verificationError = '';
        $rateKey = 'tracking-verify:'.$this->order->id.'|'.$request->ip();

        $orderKey = 'tracking-order:'.$this->order->id;
        $ipKey = 'tracking-ip:'.$request->ip();

        foreach ([$rateKey => 5, $orderKey => 15, $ipKey => 30] as $key => $limit) {
            if (! RateLimiter::tooManyAttempts($key, $limit)) {
                continue;
            }
            $seconds = RateLimiter::availableIn($key);
            $this->verificationError = "Terlalu banyak percobaan salah. Silakan coba lagi dalam {$seconds} detik.";

            return;
        }

        $inputDigits = strlen($this->phoneVerification) <= 32 ? $this->extractDigits($this->phoneVerification) : '';
        $expectedDigits = $this->extractDigits((string) $this->order->customer()
            ->where('store_id', $this->order->store_id)->value('phone'));

        $matched = strlen($inputDigits) === 4
            ? substr($expectedDigits, -4) === $inputDigits
            : $this->normalizeIndoPhone($inputDigits) === $this->normalizeIndoPhone($expectedDigits);

        if (strlen($inputDigits) < 4 || ! $matched) {
            RateLimiter::hit($orderKey, 900);
            RateLimiter::hit($ipKey, 60);
            RateLimiter::hit($rateKey, 60);
            $this->verificationError = 'Nomor HP tidak cocok dengan data order ini.';

            return;
        }

        RateLimiter::clear($rateKey);
        session()->put($this->verificationSessionKey(), now()->addMinutes(15)->timestamp);
        session()->put('tracking_documents.'.$this->order->id, [
            'until' => session($this->verificationSessionKey()),
            'token' => $this->token,
            'current' => $this->order->tracking_token,
            'customer' => $this->order->customer_id,
        ]);
        $this->isVerified = true;
        $this->phoneVerification = '';
    }

    private function verificationSessionKey(): string
    {
        return 'tracking.'.hash('sha256', $this->order->id.'|'.$this->order->customer_id.'|'.$this->order->tracking_token.'|'.$this->token);
    }

    private function extractDigits(string $value): string
    {
        return (string) preg_replace('/\D+/', '', $value);
    }

    private function normalizeIndoPhone(string $digits): string
    {
        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        return $digits;
    }

    public function render(): View
    {
        $this->isVerified = $this->order && session($this->verificationSessionKey(), 0) > now()->timestamp;
        if ($this->isVerified) {
            $this->order = ServiceOrder::withoutTenant()
                ->where('store_id', $this->order->store_id)
                ->where('customer_id', $this->order->customer_id)
                ->where('tracking_token', $this->order->tracking_token)
                ->findOrFail($this->order->id);
            $this->order->load([
                'store',
                'customer',
                'device',
                'technician',
                'items.orderPart.product',
                'payments',
                'histories.user',
            ]);
        }

        $store = $this->order?->store;

        return view('livewire.tracking.public-tracking', [
            'isInvalid' => ! $this->order,
            'errorMessage' => 'Tautan pelacakan servis tidak valid atau sudah kedaluwarsa.',
            'order' => $this->order,
            'store' => $store,
        ])->layout('components.layouts.public-tracking', [
            'title' => $this->order ? "Order {$this->order->order_number}" : 'Lacak Status Servis',
            'storeName' => $store?->name ?? 'SEMAPON Servis HP',
            'storeLogo' => $store?->logo_path ?? null,
        ]);
    }
}
