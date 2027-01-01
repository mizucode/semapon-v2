<?php

use App\Livewire\Subscription\SubscriptionManager;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\MidtransReconciliation;
use App\Services\MidtransService;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    $this->seed(RolePermissionSeeder::class);
    $this->seed(PlanSeeder::class);
    Plan::where('slug', 'business')->update(['price_monthly' => 199000, 'price_yearly' => 1990000]);
    Plan::where('slug', 'pro')->update(['price_monthly' => 399000]);

    Config::set('services.midtrans.signature_secret_key', null);
    Config::set('services.midtrans.is_production', false);
    Config::set('services.midtrans.merchant_id', 'G123456');
    Config::set('services.midtrans.client_key', 'SB-Mid-client-test');
    Config::set('services.midtrans.server_key', 'SB-Mid-server-test');

    $this->owner = User::factory()->create(['email' => 'owner-midtrans@semapon.test']);
    $this->store = Store::factory()->create([
        'name' => 'Toko Midtrans',
        'slug' => 'toko-midtrans',
        'owner_id' => $this->owner->id,
        'plan' => 'starter',
        'status' => 'active',
    ]);
    $this->membership = StoreMembership::create([
        'store_id' => $this->store->id,
        'user_id' => $this->owner->id,
        'role' => 'owner',
        'status' => 'active',
    ]);
});

test('store owner can generate midtrans snap token from checkout modal', function () {
    Http::fake([
        'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
            'token' => 'snap-token-abc-123',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-abc-123',
        ], 201),
    ]);

    $business = Plan::where('slug', 'business')->firstOrFail();

    $this->actingAs($this->owner);
    app(TenantContext::class)->setStore($this->store, $this->membership);

    Livewire::test(SubscriptionManager::class)
        ->call('selectPlan', $business->id)
        ->call('generateInvoice')
        ->call('payWithMidtrans')
        ->assertDispatched('open-midtrans-snap', token: 'snap-token-abc-123');

    $pending = SubscriptionPayment::where('store_id', $this->store->id)->sole();
    Livewire::test(SubscriptionManager::class)
        ->call('payWithMidtrans', $pending->id)
        ->assertDispatched('open-midtrans-snap', token: 'snap-token-abc-123');
    Http::assertSentCount(1);
    expect($pending->getRawOriginal('snap_token'))->not->toBe('snap-token-abc-123');
});

test('checkout does not issue invoices when Midtrans is unavailable', function () {
    config(['services.midtrans.server_key' => '']);
    $this->actingAs($this->owner);
    app(TenantContext::class)->setStore($this->store, $this->membership);
    Livewire::test(SubscriptionManager::class)
        ->call('selectPlan', Plan::where('slug', 'business')->firstOrFail()->id)
        ->assertSee('Pembayaran Midtrans belum tersedia')
        ->call('generateInvoice')->assertHasErrors('checkout');
    $this->assertDatabaseCount('subscription_payments', 0);
});

test('midtrans webhook verifies sha512 signature and activates subscription idempotently', function () {
    $business = Plan::where('slug', 'business')->firstOrFail();
    $invoice = app(SubscriptionService::class)->createInvoice($this->store, $business, 'monthly');

    $statusCode = '200';
    $grossAmount = '199000.00';
    $serverKey = 'SB-Mid-server-test';
    $validSignature = hash('sha512', $invoice->invoice_number.$statusCode.$grossAmount.$serverKey);

    $payload = [
        'order_id' => $invoice->invoice_number,
        'status_code' => $statusCode,
        'gross_amount' => $grossAmount,
        'signature_key' => 'invalid-signature',
        'transaction_status' => 'settlement',
        'transaction_id' => 'mid-trx-001',
    ];

    // Invalid signature -> 401
    $this->postJson(route('webhooks.midtrans'), $payload)->assertStatus(401);

    Http::assertNothingSent();
    Http::fake(['*/status' => Http::response(collect($payload)->except('signature_key')->all())]);

    // Valid settlement webhook -> 200 & activates business plan
    $payload['signature_key'] = $validSignature;
    $this->postJson(route('webhooks.midtrans'), $payload)->assertStatus(200);

    $firstEnd = $this->store->fresh()->subscription_ends_at;
    expect($invoice->fresh()->status)->toBe('paid')
        ->and($invoice->fresh()->gateway_name)->toBe('midtrans')
        ->and($invoice->fresh()->gateway_reference)->toBe('mid-trx-001')
        ->and($this->store->fresh()->plan)->toBe('business');

    // Repeated settlement webhook -> idempotent, no double extension
    $this->postJson(route('webhooks.midtrans'), $payload)->assertStatus(200);

    expect($this->store->fresh()->subscription_ends_at->equalTo($firstEnd))->toBeTrue()
        ->and(Subscription::withoutGlobalScopes()->where('store_id', $this->store->id)->where('status', 'active')->count())->toBe(1);
});

test('midtrans expire notification marks invoice expired without activating plan', function () {
    $pro = Plan::where('slug', 'pro')->firstOrFail();
    $invoice = app(SubscriptionService::class)->createInvoice($this->store, $pro, 'monthly');

    $statusCode = '202';
    $grossAmount = '399000.00';
    $signature = hash('sha512', $invoice->invoice_number.$statusCode.$grossAmount.'SB-Mid-server-test');

    Http::fake(['*/status' => Http::response([
        'order_id' => $invoice->invoice_number,
        'transaction_id' => 'mid-trx-exp',
        'transaction_status' => 'expire',
        'gross_amount' => $grossAmount,
    ])]);
    $this->postJson(route('webhooks.midtrans'), [
        'order_id' => $invoice->invoice_number,
        'status_code' => $statusCode,
        'gross_amount' => $grossAmount,
        'signature_key' => $signature,
        'transaction_status' => 'expire',
        'transaction_id' => 'mid-trx-exp',
    ])->assertStatus(200);

    expect($invoice->fresh()->status)->toBe('expired')
        ->and($this->store->fresh()->plan)->toBe('starter');
});

test('checkout refuses an invoice outside the current store or no longer pending', function (bool $differentStore) {
    Http::fake();
    $this->actingAs($this->owner);
    app(TenantContext::class)->setStore($this->store, $this->membership);
    $screen = Livewire::test(SubscriptionManager::class)
        ->call('selectPlan', Plan::where('slug', 'business')->firstOrFail()->id)->call('generateInvoice');
    if ($differentStore) {
        $other = Store::factory()->create(['owner_id' => $this->owner->id]);
        $membership = StoreMembership::create(['store_id' => $other->id, 'user_id' => $this->owner->id, 'role' => 'owner', 'status' => 'active']);
        session(['active_store_id' => $other->id]);
        app(TenantContext::class)->setStore($other, $membership);
    } else {
        $screen->get('activeInvoice')->update(['status' => 'cancelled']);
    }
    $screen->call('payWithMidtrans')->assertNotFound();
    Http::assertNothingSent();
})->with([true, false]);

test('checkout checks plan availability and billing cycle at invoice creation', function () {
    $plan = Plan::where('slug', 'business')->firstOrFail();
    $service = app(SubscriptionService::class);
    expect(fn () => $service->createInvoice($this->store, $plan, 'weekly'))->toThrow(InvalidArgumentException::class);
    Plan::whereKey($plan->id)->update(['is_active' => false]);
    expect(fn () => $service->createInvoice($this->store, $plan))->toThrow(InvalidArgumentException::class);
    $this->assertDatabaseCount('subscription_payments', 0);
});

test('store owner can sync settled midtrans invoice status directly without waiting for webhook', function () {
    $business = Plan::where('slug', 'business')->firstOrFail();
    $invoice = app(SubscriptionService::class)->createInvoice($this->store, $business, 'monthly');
    $invoice->forceFill(['snap_token' => 'snap-token-sync'])->save();

    Http::fake([
        "https://api.sandbox.midtrans.com/v2/{$invoice->invoice_number}/status" => Http::response([
            'order_id' => $invoice->invoice_number,
            'transaction_status' => 'settlement',
            'transaction_id' => 'mid-sync-001',
            'gross_amount' => '199000.00',
        ], 200),
    ]);

    $this->actingAs($this->owner);
    app(TenantContext::class)->setStore($this->store, $this->membership);

    Livewire::test(SubscriptionManager::class)
        ->call('syncMidtransStatus', $invoice->id)
        ->assertSee('Paket Aktif: Business')
        ->assertSee('Pemakaian paket Business');

    expect($invoice->fresh()->status)->toBe('paid')
        ->and($invoice->fresh()->gateway_reference)->toBe('mid-sync-001')
        ->and($this->store->fresh()->plan)->toBe('business');
});

test('creating or paying an invoice automatically cancels previous pending invoices for the same store', function () {
    $pro = Plan::where('slug', 'pro')->firstOrFail();
    $business = Plan::where('slug', 'business')->firstOrFail();
    $service = app(SubscriptionService::class);

    $first = $service->createInvoice($this->store, $pro, 'monthly');
    $second = $service->createInvoice($this->store, $business, 'monthly');

    expect($first->fresh()->status)->toBe('cancelled')
        ->and($second->fresh()->status)->toBe('pending');

    // Simulate legacy extra pending invoice still present before payment confirmation
    $stale = SubscriptionPayment::create([
        'store_id' => $this->store->id,
        'plan_id' => $pro->id,
        'plan_name_snapshot' => $pro->name,
        'amount' => $pro->price_monthly,
        'discount_amount' => 0,
        'billing_cycle' => 'monthly',
        'payment_method' => 'midtrans',
        'gateway_name' => 'midtrans',
        'status' => 'pending',
    ]);

    $service->confirmPayment($second);

    expect($second->fresh()->status)->toBe('paid')
        ->and($stale->fresh()->status)->toBe('cancelled');
});

function midtransTestInvoice(Store $store): SubscriptionPayment
{
    $invoice = app(SubscriptionService::class)->createInvoice($store, Plan::where('slug', 'business')->firstOrFail());
    $invoice->forceFill(['snap_token' => 'test-token'])->save();

    return $invoice;
}

/** @return array{order_id:string, transaction_id:string, transaction_status:string, gross_amount:string} */
function midtransTestStatus(SubscriptionPayment $invoice, string $status): array
{
    return [
        'order_id' => $invoice->invoice_number,
        'transaction_id' => 'trx-'.$invoice->id,
        'transaction_status' => $status,
        'gross_amount' => (string) $invoice->amount,
    ];
}

test('webhook waits for authoritative status and retries a temporary outage', function () {
    $invoice = midtransTestInvoice($this->store);
    $payload = midtransTestStatus($invoice, 'settlement') + [
        'status_code' => '200',
        'signature_key' => hash('sha512', $invoice->invoice_number.'200'.$invoice->amount.'SB-Mid-server-test'),
    ];
    Http::fakeSequence()->pushStatus(503)->push(midtransTestStatus($invoice, 'pending'))->push($payload);
    $this->postJson(route('webhooks.midtrans'), $payload)->assertStatus(503);
    $this->postJson(route('webhooks.midtrans'), $payload)->assertOk();
    expect($invoice->refresh()->status)->toBe('pending');
    $this->postJson(route('webhooks.midtrans'), $payload)->assertOk();
    expect($invoice->refresh()->status)->toBe('paid');
    $events = DB::table('midtrans_events')->get();
    expect($events)->toHaveCount(3)
        ->and($events->toJson())->not->toContain($payload['signature_key'], 'test-token', 'SB-Mid-server-test');
});

test('inconsistent status responses require review before activation', function (string $field, string $value) {
    $invoice = midtransTestInvoice($this->store);
    $response = midtransTestStatus($invoice, 'settlement');
    $response[$field] = $value;
    Http::fakeSequence()->push($response);
    app(MidtransReconciliation::class)->sync($invoice, 'owner');
    expect($invoice->refresh()->status)->toBe('pending')
        ->and($invoice->payment_review)->not->toBeNull()
        ->and($this->store->refresh()->plan)->toBe('starter');
})->with([['gross_amount', '199000.99'], ['order_id', 'INV-other'], ['merchant_id', 'other'], ['transaction_status', 'unknown']]);

test('scheduled reconciliation synchronizes cancellation and retries when necessary', function () {
    $invoice = midtransTestInvoice($this->store);
    midtransTestInvoice($this->store)->forceFill(['reconcile_at' => now()->addDay()])->save();
    $pending = midtransTestStatus($invoice, 'pending');
    Http::fakeSequence()->push($pending)->pushStatus(503)->push($pending)->push(midtransTestStatus($invoice, 'cancel'));
    $this->artisan('semapon:reconcile-midtrans')->assertSuccessful();
    $this->assertDatabaseHas('midtrans_events', ['payment_id' => $invoice->id, 'result' => 'cancel_retry']);
    $this->travel(6)->minutes();
    $this->artisan('semapon:reconcile-midtrans')->assertSuccessful();
    expect($invoice->refresh()->midtrans_status)->toBe('cancel')
        ->and($invoice->status)->toBe('cancelled');
    Http::assertSent(fn ($request) => $request->method() === 'POST' && str_ends_with($request->url(), '/'.$invoice->invoice_number.'/cancel'));
});

test('late settlement is flagged and cannot replace a newer invoice', function () {
    $invoice = midtransTestInvoice($this->store);
    $newInvoice = midtransTestInvoice($this->store);
    Http::fakeSequence()->push(midtransTestStatus($invoice, 'settlement'));
    app(MidtransReconciliation::class)->sync($invoice, 'webhook');
    expect($invoice->refresh()->payment_review)->toBe('late_payment')
        ->and($newInvoice->refresh()->status)->toBe('pending')
        ->and($this->store->refresh()->plan)->toBe('starter');
});

test('scheduled reconciliation recovers a missed payment then handles reversals exactly once', function (string $status) {
    $invoice = midtransTestInvoice($this->store);
    $reversal = midtransTestStatus($invoice, $status);
    Http::fakeSequence()->push(midtransTestStatus($invoice, 'settlement'))->push($reversal)->push($reversal);
    $this->artisan('semapon:reconcile-midtrans')->assertSuccessful();
    expect($this->store->refresh()->plan)->toBe('business');
    $sync = app(MidtransReconciliation::class);
    $sync->sync($invoice, 'webhook');
    $sync->sync($invoice, 'webhook');
    expect($invoice->refresh()->status)->toBe('refunded')
        ->and($invoice->refunded_amount)->toBe($invoice->amount)
        ->and($this->store->refresh()->plan)->toBe('free')
        ->and((float) DB::table('midtrans_events')->sum('refund_delta'))->toBe(199000.0);
})->with(['refund', 'chargeback', 'deny', 'cancel']);

test('partial refunds are cumulative and preserve access until fully refunded', function () {
    $invoice = midtransTestInvoice($this->store);
    $partial = midtransTestStatus($invoice, 'partial_refund') + ['refund_amount' => '50000.00'];
    Http::fakeSequence()->push(midtransTestStatus($invoice, 'settlement'))->push($partial)->push($partial)
        ->push(midtransTestStatus($invoice, 'refund'));
    $sync = app(MidtransReconciliation::class);
    $sync->sync($invoice, 'scheduler');
    $sync->sync($invoice, 'webhook');
    $sync->sync($invoice, 'webhook');
    expect($invoice->refresh()->refunded_amount)->toBe('50000.00')
        ->and($this->store->refresh()->plan)->toBe('business');
    $firstMonth = now()->copy();
    $this->travelTo(now()->addMonthNoOverflow()->startOfMonth());
    $sync->sync($invoice, 'webhook');
    $billing = app(SubscriptionService::class);
    expect($billing->getMonthlyRevenueSummary($firstMonth->year, $firstMonth->month)['refunds'])->toBe(50000.0)
        ->and($billing->getMonthlyRevenueSummary()['refunds'])->toBe(149000.0)
        ->and($this->store->refresh()->plan)->toBe('free')
        ->and((float) DB::table('midtrans_events')->sum('refund_delta'))->toBe(199000.0);
});

test('a refund never revokes a subsequent renewal', function () {
    $first = midtransTestInvoice($this->store);
    Http::fakeSequence()->push(midtransTestStatus($first, 'settlement'))->push(midtransTestStatus($first, 'refund'));
    $sync = app(MidtransReconciliation::class);
    $sync->sync($first, 'webhook');
    $second = midtransTestInvoice($this->store);
    app(SubscriptionService::class)->confirmPayment($second);
    $end = $this->store->refresh()->subscription_ends_at;
    $sync->sync($first, 'webhook');
    expect($first->refresh()->payment_review)->toBe('check_entitlement')
        ->and($this->store->refresh()->subscription_ends_at->equalTo($end))->toBeTrue();
});

test('capture waits for fraud acceptance before granting a renewal and preserves the previous term on reversal', function () {
    $end = now()->addDays(12)->startOfDay();
    $this->store->update(['plan' => 'business', 'subscription_ends_at' => $end]);
    $invoice = midtransTestInvoice($this->store);
    $capture = midtransTestStatus($invoice, 'capture');
    Http::fakeSequence()->push($capture + ['fraud_status' => 'challenge'])->push($capture + ['fraud_status' => 'accept'])
        ->push(midtransTestStatus($invoice, 'deny'));
    $sync = app(MidtransReconciliation::class);
    expect($sync->sync($invoice, 'webhook'))->toBe('pending')
        ->and($sync->sync($invoice, 'webhook'))->toBe('paid')
        ->and($this->store->refresh()->subscription_ends_at->equalTo($end->copy()->addMonthNoOverflow()))->toBeTrue()
        ->and($sync->sync($invoice, 'webhook'))->toBe('refunded')
        ->and($this->store->refresh()->subscription_ends_at->equalTo($end))->toBeTrue();
});

test('owner sees an invoice already confirmed by webhook without a second status request', function () {
    $invoice = midtransTestInvoice($this->store);
    Http::fakeSequence()->push(midtransTestStatus($invoice, 'settlement'));
    app(MidtransReconciliation::class)->sync($invoice, 'webhook');
    $this->actingAs($this->owner);
    app(TenantContext::class)->setStore($this->store, $this->membership);
    Livewire::test(SubscriptionManager::class)->call('syncMidtransStatus', $invoice->id)->assertSee('Paket Aktif: Business');
    Http::assertSentCount(1);
});

test('unpaid invoice without a snap transaction expires on schedule', function () {
    $invoice = app(SubscriptionService::class)->createInvoice($this->store, Plan::where('slug', 'business')->firstOrFail());
    $this->travel(4)->days();
    $this->artisan('semapon:reconcile-midtrans')->assertSuccessful();
    expect($invoice->refresh()->status)->toBe('expired');
    Http::assertNothingSent();
});

test('new Snap checkouts follow the platform payment method selection', function (string $selection, ?array $expected) {
    PlatformSetting::setValue('midtrans_payment_methods', $selection);
    Http::fakeSequence()->push(['token' => 'sandbox-token', 'redirect_url' => 'https://app.sandbox.midtrans.com/'], 201);
    $invoice = app(SubscriptionService::class)->createInvoice($this->store, Plan::where('slug', 'pro')->firstOrFail());
    app(MidtransService::class)->createSnapTransaction($invoice);
    Http::assertSent(function ($request) use ($expected): bool {
        return $expected === null
            ? ! array_key_exists('enabled_payments', $request->data())
            : $request['enabled_payments'] === $expected;
    });
})->with([['', null], ['bca_va,other_qris', ['bca_va', 'other_qris']]]);
