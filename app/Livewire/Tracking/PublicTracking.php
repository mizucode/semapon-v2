<?php

namespace App\Livewire\Tracking;

use App\Models\ServiceOrder;
use App\Services\TrackingTokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.public-tracking')]
class PublicTracking extends Component
{
    public string $token = '';

    public ?ServiceOrder $order = null;

    public bool $isInvalid = false;

    public string $errorMessage = '';

    public bool $isVerified = false;

    public string $phoneVerification = '';

    public string $verificationError = '';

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

        $customerPhoneDigits = $this->extractDigits((string) ($this->order->customer?->phone ?? ''));
        if (strlen($customerPhoneDigits) < 4 || session()->get($this->verificationSessionKey()) === true) {
            $this->isVerified = true;
        }
    }

    public function verifyPhone(Request $request): void
    {
        if (! $this->order) {
            return;
        }

        $this->order->loadMissing('customer');
        $this->verificationError = '';
        $rateKey = 'tracking-verify:'.$this->order->id.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $this->verificationError = "Terlalu banyak percobaan salah. Silakan coba lagi dalam {$seconds} detik.";

            return;
        }

        $inputDigits = $this->extractDigits($this->phoneVerification);
        $expectedDigits = $this->extractDigits((string) ($this->order->customer?->phone ?? ''));

        if (strlen($inputDigits) < 4) {
            $this->verificationError = 'Masukkan minimal 4 digit terakhir nomor HP Anda.';

            return;
        }

        $matched = strlen($inputDigits) === 4
            ? substr($expectedDigits, -4) === $inputDigits
            : $this->normalizeIndoPhone($inputDigits) === $this->normalizeIndoPhone($expectedDigits);

        if (! $matched) {
            RateLimiter::hit($rateKey, 60);
            $this->verificationError = 'Nomor HP tidak cocok dengan data order ini.';

            return;
        }

        RateLimiter::clear($rateKey);
        session()->put($this->verificationSessionKey(), true);
        $this->isVerified = true;
        $this->phoneVerification = '';
    }

    private function verificationSessionKey(): string
    {
        return 'public_tracking_verified_'.$this->order->id;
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

    public function render()
    {
        if ($this->order) {
            $this->order->loadMissing([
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
            'order' => $this->order,
            'store' => $store,
        ])->layout('components.layouts.public-tracking', [
            'title' => $this->order ? "Order {$this->order->order_number}" : 'Lacak Status Servis',
            'storeName' => $store?->name ?? 'SEMAPON Servis HP',
            'storePhone' => $store?->phone ?? null,
            'storeLogo' => $store?->logo_path ?? null,
        ]);
    }
}
