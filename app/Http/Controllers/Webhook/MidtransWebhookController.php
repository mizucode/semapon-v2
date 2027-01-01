<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use App\Services\MidtransReconciliation;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        MidtransService $midtransService,
        MidtransReconciliation $reconciliation
    ): JsonResponse {
        $validated = $request->validate([
            'order_id' => ['required', 'string'],
            'status_code' => ['required', 'string'],
            'gross_amount' => ['required', 'string'],
            'signature_key' => ['required', 'string'],
            'transaction_status' => ['required', 'string'],
            'fraud_status' => ['nullable', 'string'],
            'transaction_id' => ['nullable', 'string'],
        ]);

        if (! $midtransService->verifySignature(
            $validated['order_id'],
            $validated['status_code'],
            $validated['gross_amount'],
            $validated['signature_key']
        )) {
            return response()->json(['message' => 'Invalid Midtrans signature'], 401);
        }

        $invoice = SubscriptionPayment::withoutGlobalScopes()
            ->where('gateway_name', 'midtrans')
            ->where('invoice_number', $validated['order_id'])->firstOrFail();
        $result = $reconciliation->sync($invoice, 'webhook');

        return response()->json(['status' => $result ?? 'retry'], $result === null ? 503 : 200);
    }
}
