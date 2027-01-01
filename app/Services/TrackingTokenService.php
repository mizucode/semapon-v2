<?php

namespace App\Services;

use App\Models\ServiceOrder;
use App\Models\ServiceTrackingToken;
use Illuminate\Support\Facades\DB;

class TrackingTokenService
{
    /**
     * Generate a new 256-bit secure tracking token for a service order.
     *
     * @return array{plain_token: string, token: ServiceTrackingToken}
     */
    public function generateToken(ServiceOrder $order, int $validDays = 90): array
    {
        // 256-bit secure random token (32 bytes = 64 hex characters)
        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);

        $tokenRecord = ServiceTrackingToken::create([
            'store_id' => $order->store_id,
            'service_order_id' => $order->id,
            'token_hash' => $tokenHash,
            'expires_at' => now()->addDays($validDays),
        ]);

        return [
            'plain_token' => $plainToken,
            'token' => $tokenRecord,
        ];
    }

    public function resolveOrder(string $plainToken, ?string $clientIp = null): ?ServiceOrder
    {
        $identifier = trim($plainToken);
        $orders = ServiceOrder::withoutTenant();

        if (preg_match('/^ORD-[A-Za-z0-9-]{1,46}$/D', $identifier)) {
            $matches = $orders->where('order_number', $identifier)->limit(2)->get(['id', 'tracking_token']);
            if ($matches->count() !== 1) {
                return null;
            }

            $orders = ServiceOrder::withoutTenant()->whereKey($matches->first()->id);
            $identifier = (string) $matches->first()->tracking_token;
        }

        if (! preg_match('/^[a-f0-9]{64}$/D', $identifier)) {
            return null;
        }

        $record = ServiceTrackingToken::withoutTenant()
            ->where('token_hash', hash('sha256', $identifier))->valid()->first();

        if (! $record) {
            return null;
        }

        $order = $orders->where('store_id', $record->store_id)
            ->whereKey($record->service_order_id)
            ->with('store:id,name,logo_path')->first(['id', 'store_id', 'customer_id', 'order_number', 'tracking_token']);

        if ($order && $clientIp !== null) {
            $record->update(['last_accessed_at' => now(), 'last_accessed_ip' => $clientIp]);
        }

        return $order;
    }

    /**
     * Revoke all active tracking tokens for a given service order.
     */
    public function revokeTokensForOrder(ServiceOrder $order): void
    {
        ServiceTrackingToken::where('service_order_id', $order->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    /**
     * Regenerate tracking token: revokes old ones and creates a fresh token.
     */
    public function regenerateToken(ServiceOrder $order, int $validDays = 90): string
    {
        return DB::transaction(function () use ($order, $validDays) {
            $this->revokeTokensForOrder($order);

            $result = $this->generateToken($order, $validDays);

            // Also keep service_orders.tracking_token updated for legacy/shortcut access
            $order->update([
                'tracking_token' => $result['plain_token'],
            ]);

            return $result['plain_token'];
        });
    }
}
