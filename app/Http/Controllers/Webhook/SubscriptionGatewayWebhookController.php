<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionGatewayWebhookController extends Controller
{
    public function __invoke(string $gateway, Request $request, SubscriptionService $subscriptionService): JsonResponse
    {
        $secret = (string) config('semapon.gateway_webhook_secret');
        $signature = (string) $request->header('X-Semapon-Signature', '');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        if (! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid signature'], 401);
        }

        $validated = $request->validate([
            'invoice_number' => ['required', 'string'],
            'reference' => ['required', 'string'],
            'status' => ['required', 'in:paid,failed,expired,cancelled'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $subscriptionService->handleGatewayCallback(
            gateway: $gateway,
            invoiceNumber: $validated['invoice_number'],
            reference: $validated['reference'],
            eventStatus: $validated['status'],
            paidAmount: (float) $validated['amount'],
        );

        return response()->json(['status' => 'ok']);
    }
}
