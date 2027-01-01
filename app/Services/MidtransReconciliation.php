<?php

namespace App\Services;

use App\Models\Store;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use UnexpectedValueException;

class MidtransReconciliation
{
    public function __construct(private MidtransService $midtrans, private SubscriptionService $subscriptions) {}

    public function sync(SubscriptionPayment $invoice, string $source): ?string
    {
        if ($invoice->gateway_name !== 'midtrans') {
            throw new UnexpectedValueException('Gateway tidak sesuai.');
        }

        try {
            $data = $this->midtrans->fetchTransactionStatus($invoice->invoice_number);
        } catch (UnexpectedValueException) {
            return $this->recordFailure($invoice, $source, 'identity_mismatch');
        } catch (ConnectionException|RuntimeException) {
            return $this->recordFailure($invoice, $source, 'unavailable');
        }

        if (! $data) {
            return $this->recordFailure($invoice, $source, 'not_found');
        }

        $remote = $data['transaction_status'];
        $mapped = $this->midtrans->mapTransactionStatus($remote, $data['fraud_status']);
        if ($mapped === 'unknown') {
            return $this->recordFailure($invoice, $source, 'unknown_status');
        }

        $result = DB::transaction(function () use ($invoice, $source, $data, $mapped, $remote): string {
            $store = Store::withoutGlobalScopes()->lockForUpdate()->findOrFail($invoice->store_id);
            $payment = SubscriptionPayment::withoutGlobalScopes()->lockForUpdate()->findOrFail($invoice->id);
            $previous = $payment->status;
            $refunded = (float) $payment->refunded_amount;
            $reference = $data['transaction_id'];

            if (! preg_match('/^\d{1,10}(?:\.0{1,2})?$/D', $data['gross_amount'])
                || (float) $data['gross_amount'] !== (float) $payment->amount) {
                $payment->payment_review = 'amount_mismatch';
            } elseif ($payment->gateway_reference && $payment->gateway_reference !== $reference) {
                $payment->payment_review = 'reference_mismatch';
            } else {
                if (in_array($payment->payment_review, ['identity_mismatch', 'amount_mismatch', 'reference_mismatch', 'unknown_status', 'check_refund_amount'], true)) {
                    $payment->payment_review = null;
                }
                $payment->midtrans_status = $remote;
                if ($previous === 'pending' && in_array($mapped, ['paid', 'expired', 'cancelled', 'failed'], true)) {
                    $this->subscriptions->handleGatewayCallback('midtrans', $payment->invoice_number, $reference, $mapped, (float) $payment->amount);
                    $payment->refresh();
                    $payment->payment_review = null;
                    $payment->midtrans_status = $remote;
                } elseif ($previous === 'pending' && $mapped === 'pending' && $payment->due_at?->isPast()) {
                    $payment->status = 'expired';
                } elseif ($mapped === 'paid' && ! in_array($previous, ['paid', 'refunded'], true)) {
                    $payment->gateway_reference = $reference;
                    $payment->payment_review = 'late_payment';
                } elseif ($mapped === 'refunded' && $payment->payment_review === 'late_payment' && $remote === 'refund') {
                    $payment->payment_review = null;
                } elseif ($mapped === 'refunded' || (in_array($previous, ['paid', 'refunded'], true) && in_array($remote, ['deny', 'cancel'], true))) {
                    $this->reverse($payment, $store, $remote, $data['refund_amount']);
                }
            }

            $cancel = in_array($payment->status, ['cancelled', 'expired'], true) && $remote === 'pending' && ! $payment->payment_review;
            $payment->reconcile_at = match (true) {
                $cancel => now()->addMinutes(5),
                $payment->status === 'pending' => now()->addMinutes(10),
                $payment->status === 'paid' && $payment->paid_at?->gt(now()->subHour()) => now()->addMinutes(5),
                default => now()->addDay(),
            };
            $payment->save();
            if ($payment->payment_review || $source !== 'scheduler' || $previous !== $payment->status || $payment->wasChanged('midtrans_status') || $cancel || $refunded !== (float) $payment->refunded_amount) {
                $this->logEvent($payment, $source, $previous, $payment->payment_review ?? ($cancel ? 'cancel_requested' : 'verified'), (float) $payment->refunded_amount - $refunded);
            }

            return $payment->payment_review ? 'review' : ($cancel ? 'cancel_requested' : $payment->status);
        }, 3);

        if ($result !== 'cancel_requested') {
            return $result;
        }

        try {
            $this->midtrans->cancelPending($invoice->invoice_number);
        } catch (ConnectionException|RuntimeException) {
            return $this->recordFailure($invoice, $source, 'cancel_retry');
        }

        return DB::transaction(function () use ($invoice, $source): string {
            $payment = SubscriptionPayment::withoutGlobalScopes()->lockForUpdate()->findOrFail($invoice->id);
            if ($payment->midtrans_status === 'pending' && in_array($payment->status, ['cancelled', 'expired'], true)) {
                $payment->midtrans_status = 'cancel';
                $payment->save();
                $this->logEvent($payment, $source, $payment->status, 'cancel_confirmed');
            }

            return $payment->status;
        });
    }

    private function reverse(SubscriptionPayment $payment, Store $store, string $remote, ?string $amount): void
    {
        if (! in_array($payment->status, ['paid', 'refunded'], true)) {
            $payment->payment_review = 'unmatched_refund';

            return;
        }

        $partial = str_starts_with($remote, 'partial_');
        if ($partial && (! preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $amount ?? '') || (float) $amount <= 0 || (float) $amount > (float) $payment->amount)) {
            $payment->payment_review = 'check_refund_amount';

            return;
        }

        $total = (float) ($partial ? $amount : $payment->amount);
        if (! $partial && $amount !== null && (float) $amount !== $total) {
            $payment->payment_review = 'check_refund_amount';

            return;
        }
        if ($total <= (float) $payment->refunded_amount) {
            return;
        }

        $payment->status = 'refunded';
        $payment->refunded_amount = $total;
        $payment->refunded_at = now();
        $payment->refund_reason = 'Midtrans '.$remote;
        if ($total < (float) $payment->amount) {
            return;
        }

        $subscription = Subscription::withoutGlobalScopes()->where('store_id', $store->id)
            ->where('status', 'active')->lockForUpdate()->find($payment->subscription_id);
        if (! $subscription || ! $payment->period_ends_at || ! $payment->period_starts_at
            || ! $store->subscription_ends_at?->equalTo($payment->period_ends_at)
            || ! $subscription->ends_at?->equalTo($payment->period_ends_at)
            || $store->plan !== $payment->plan?->slug) {
            $payment->payment_review = 'check_entitlement';

            return;
        }

        if ($payment->period_starts_at->isFuture()) {
            $subscription->update(['ends_at' => $payment->period_starts_at]);
            $store->update(['subscription_ends_at' => $payment->period_starts_at]);
        } else {
            $subscription->update(['status' => 'cancelled', 'cancelled_at' => now(), 'ends_at' => now()]);
            $store->update(['plan' => 'free', 'subscription_ends_at' => now()]);
        }
    }

    private function recordFailure(SubscriptionPayment $invoice, string $source, string $reason): ?string
    {
        return DB::transaction(function () use ($invoice, $source, $reason): ?string {
            $payment = SubscriptionPayment::withoutGlobalScopes()->lockForUpdate()->findOrFail($invoice->id);
            $previous = $payment->status;
            if ($reason === 'not_found' && $previous === 'pending' && $payment->due_at?->isPast()) {
                $payment->status = 'expired';
            }
            if (in_array($reason, ['identity_mismatch', 'unknown_status'], true)) {
                $payment->payment_review = $reason;
            }
            $payment->reconcile_at = $reason === 'not_found' && $payment->status !== 'pending'
                ? now()->addDay()
                : now()->addMinutes($reason === 'not_found' ? 30 : 5);
            $payment->save();
            $this->logEvent($payment, $source, $previous, $reason);
            if (in_array($reason, ['unavailable', 'cancel_retry'], true)) {
                Log::warning('Midtrans perlu dicoba kembali', ['payment_id' => $payment->id, 'result' => $reason]);
            }

            return null;
        });
    }

    private function logEvent(SubscriptionPayment $payment, string $source, string $previous, string $result, float $refundDelta = 0): void
    {
        DB::table('midtrans_events')->insert([
            'payment_id' => $payment->id,
            'source' => $source,
            'gateway_status' => $payment->midtrans_status,
            'previous_status' => $previous,
            'local_status' => $payment->status,
            'result' => $result,
            'refund_delta' => $refundDelta,
            'created_at' => now(),
        ]);
    }
}
