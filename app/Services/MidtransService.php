<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\SubscriptionPayment;
use Exception;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransService
{
    public const PAYMENT_METHODS = [
        'Virtual Account' => [
            'bca_va' => 'BCA', 'echannel' => 'Mandiri Bill', 'bni_va' => 'BNI', 'bri_va' => 'BRI',
            'permata_va' => 'Permata', 'cimb_va' => 'CIMB Niaga', 'danamon_va' => 'Danamon',
            'bsi_va' => 'BSI', 'seabank_va' => 'SeaBank', 'saqu_va' => 'Bank Saqu',
        ],
        'Dompet digital dan QRIS' => [
            'gopay' => 'GoPay', 'shopeepay' => 'ShopeePay', 'ovo' => 'OVO', 'dana' => 'DANA', 'other_qris' => 'QRIS',
        ],
        'Kartu dan cicilan' => ['credit_card' => 'Kartu kredit/debit', 'akulaku' => 'Akulaku', 'kredivo' => 'Kredivo'],
        'Gerai ritel' => ['alfamart' => 'Alfamart', 'indomaret' => 'Indomaret'],
    ];

    /** @return list<string> */
    public static function paymentMethodCodes(): array
    {
        return array_keys(array_merge(...array_values(self::PAYMENT_METHODS)));
    }

    /** @return list<string>|null */
    public static function enabledPayments(): ?array
    {
        $selection = PlatformSetting::getValue('midtrans_payment_methods', '');
        if ($selection === '') {
            return null;
        }

        return array_values(array_intersect(self::paymentMethodCodes(), explode(',', $selection)));
    }

    public function isConfigured(): bool
    {
        return ! empty(config('services.midtrans.server_key'))
            && ! empty(config('services.midtrans.client_key'));
    }

    public function getSnapBaseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    public function getApiBaseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    public function getSnapScriptUrl(): string
    {
        return $this->getSnapBaseUrl().'/snap/snap.js';
    }

    /**
     * Create a Midtrans Snap transaction for a pending subscription invoice.
     *
     * @return array{token: string, redirect_url: string}
     */
    public function createSnapTransaction(SubscriptionPayment $invoice): array
    {
        if ($invoice->status !== 'pending' || $invoice->payment_review || $invoice->due_at?->isPast()) {
            throw new Exception('Invoice sudah diproses.');
        }
        if (! $this->isConfigured()) {
            throw new Exception('Kredensial Midtrans belum dikonfigurasi.');
        }

        if ($invoice->snap_token) {
            return [
                'token' => $invoice->snap_token,
                'redirect_url' => $this->getSnapBaseUrl().'/snap/v2/vtweb/'.$invoice->snap_token,
            ];
        }

        $invoice->loadMissing(['store.owner', 'plan']);
        $store = $invoice->store;
        $owner = $store?->owner;
        $grossAmount = (int) round((float) $invoice->amount);

        if ($grossAmount <= 0) {
            throw new Exception('Nominal invoice harus lebih dari Rp 0 untuk pembayaran Midtrans.');
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $invoice->invoice_number,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => [
                [
                    'id' => $invoice->plan?->slug ?? 'plan',
                    'price' => $grossAmount,
                    'quantity' => 1,
                    'name' => mb_substr('Langganan '.($invoice->plan_name_snapshot ?? $invoice->plan?->name ?? 'SEMAPON').' ('.$invoice->billing_cycle.')', 0, 50),
                ],
            ],
            'customer_details' => [
                'first_name' => $owner?->name ?? $store?->name ?? 'Pelanggan SEMAPON',
                'email' => $owner?->email ?? $store?->email ?? 'billing@semapon.com',
            ],
        ];

        $phone = $store?->formatted_phone ?: $owner?->formatted_phone;
        if ($phone) {
            $payload['customer_details']['phone'] = $phone;
        }

        $methods = self::enabledPayments();
        if ($methods === []) {
            throw new RuntimeException('Tidak ada metode pembayaran Midtrans yang valid.');
        }
        if ($methods !== null) {
            $payload['enabled_payments'] = $methods;
        }

        $response = $this->client()
            ->timeout(15)
            ->post($this->getSnapBaseUrl().'/snap/v1/transactions', $payload);

        if (! $response->successful()) {
            $message = $response->json('error_messages.0') ?? 'Gagal membuat transaksi Midtrans Snap.';
            throw new Exception($message);
        }

        $token = (string) $response->json('token');
        $redirectUrl = (string) $response->json('redirect_url');

        if ($token === '') {
            throw new Exception('Midtrans tidak mengembalikan Snap token.');
        }

        $invoice->snap_token = $token;
        $invoice->reconcile_at = now()->addMinutes(5);
        $invoice->save();
        if ($invoice->refresh()->status !== 'pending') {
            throw new RuntimeException('Invoice sudah ditutup.');
        }

        return [
            'token' => $token,
            'redirect_url' => $redirectUrl,
        ];
    }

    /**
     * Verify official Midtrans webhook SHA-512 signature_key.
     */
    public function verifySignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $serverKey = (string) (config('services.midtrans.signature_secret_key') ?: config('services.midtrans.server_key'));
        if ($serverKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }

    private function client(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Midtrans belum dikonfigurasi.');
        }

        return Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->withoutRedirecting()->acceptJson()->connectTimeout(3)->timeout(7);
    }

    public function cancelPending(string $orderId): void
    {
        $response = $this->client()->post($this->getApiBaseUrl().'/v2/'.rawurlencode($orderId).'/cancel');
        if (! $response->successful() || $response->json('transaction_status') !== 'cancel'
            || $response->json('order_id') !== $orderId) {
            throw new RuntimeException('Pembatalan belum dikonfirmasi.');
        }
    }

    /** @return array{transaction_status:string, transaction_id:string, gross_amount:string, refund_amount:?string, fraud_status:?string}|null */
    public function fetchTransactionStatus(string $orderId): ?array
    {
        $response = $this->client()->get($this->getApiBaseUrl().'/v2/'.rawurlencode($orderId).'/status');
        if (($response->successful() || $response->status() === 404) && (string) $response->json('status_code') === '404') {
            return null;
        }

        if (! $response->successful() || ! is_string($response->json('transaction_status'))
            || ($response->json('fraud_status') !== null && ! is_string($response->json('fraud_status')))) {
            throw new RuntimeException('Status Midtrans belum tersedia.');
        }

        $merchant = config('services.midtrans.merchant_id');
        $reference = $response->json('transaction_id');
        if ($response->json('order_id') !== $orderId || ! is_string($reference) || trim($reference) === '' || strlen($reference) > 120
            || $response->json('currency', 'IDR') !== 'IDR'
            || ($merchant && $response->json('merchant_id', $merchant) !== $merchant)) {
            throw new \UnexpectedValueException('Identitas transaksi tidak sesuai.');
        }

        return [
            'transaction_status' => $response->json('transaction_status'),
            'fraud_status' => $response->json('fraud_status'),
            'transaction_id' => $reference,
            'gross_amount' => (string) $response->json('gross_amount'),
            'refund_amount' => $response->json('refund_amount') === null ? null : (string) $response->json('refund_amount'),
        ];
    }

    public function mapTransactionStatus(string $transactionStatus, ?string $fraudStatus = null): string
    {
        return match ($transactionStatus) {
            'capture' => $fraudStatus === 'accept' ? 'paid' : 'pending',
            'settlement' => $fraudStatus === null || $fraudStatus === 'accept' ? 'paid' : 'pending',
            'pending', 'authorize' => 'pending',
            'expire' => 'expired',
            'cancel' => 'cancelled',
            'deny', 'failure' => 'failed',
            'refund', 'partial_refund', 'chargeback', 'partial_chargeback' => 'refunded',
            default => 'unknown',
        };
    }
}
