<?php

use App\Livewire\SuperAdmin\PromoManager;
use App\Models\Plan;
use App\Models\Promo;
use App\Models\Reminder;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PlatformAnalyticsService;
use App\Services\SubscriptionReminderService;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    session()->put('auth.password_confirmed_at', now()->timestamp);
    $this->seed(RolePermissionSeeder::class);
    $this->seed(PlanSeeder::class);
    Plan::where('slug', 'business')->update(['price_monthly' => 199000, 'price_yearly' => 1990000]);

    $this->superAdmin = User::factory()->create(['email' => 'sa-p4@semapon.test']);
    $this->platformStore = Store::factory()->create([
        'slug' => 'platform-hq',
        'owner_id' => $this->superAdmin->id,
        'is_internal' => true,
        'plan' => 'pro',
    ]);
    StoreMembership::create([
        'store_id' => $this->platformStore->id,
        'user_id' => $this->superAdmin->id,
        'role' => 'super_admin',
        'status' => 'active',
    ]);

    $this->owner = User::factory()->create(['email' => 'owner-p4@semapon.test']);
    $this->store = Store::factory()->create([
        'name' => 'Toko Analitik P4',
        'slug' => 'toko-analitik-p4',
        'owner_id' => $this->owner->id,
        'plan' => 'starter',
        'status' => 'active',
    ]);
    StoreMembership::create([
        'store_id' => $this->store->id,
        'user_id' => $this->owner->id,
        'role' => 'owner',
        'status' => 'active',
    ]);
});

test('super admin analytics and promos routes reject non-superadmin roles', function () {
    foreach (['superadmin.analytics', 'superadmin.promos'] as $routeName) {
        app(TenantContext::class)->clear();
        $this->actingAs($this->superAdmin)->get(route($routeName))->assertStatus(200);

        app(TenantContext::class)->clear();
        $this->actingAs($this->owner)->get(route($routeName))->assertStatus(403);
    }
});

test('subscription reminders H-7, H-3, H-1 do not duplicate on repeated runs', function () {
    $this->store->update([
        'subscription_ends_at' => now()->addDays(7),
    ]);

    $service = app(SubscriptionReminderService::class);
    $first = $service->sendDueReminders();
    $second = $service->sendDueReminders();

    expect($first['h_7'])->toBe(1)
        ->and($second['h_7'])->toBe(0)
        ->and(Reminder::withoutGlobalScopes()->where('store_id', $this->store->id)->where('type', 'subscription_due')->count())->toBe(1);
});

test('promo voucher enforces usage quota atomically and calculates discount', function () {
    $this->actingAs($this->superAdmin);

    Livewire::test(PromoManager::class)
        ->call('openCreateModal')
        ->set('code', 'HEMAT50')
        ->set('name', 'Diskon Uji 50%')
        ->set('discount_type', 'percent')
        ->set('discount_value', '50')
        ->set('max_discount', '75000')
        ->set('usage_limit', '1')
        ->call('savePromo')
        ->assertHasNoErrors();

    $promo = Promo::where('code', 'HEMAT50')->firstOrFail();
    $business = Plan::where('slug', 'business')->firstOrFail();
    $service = app(SubscriptionService::class);

    // First redemption succeeds (50% of 199000 = 99500, capped at 75000 -> 124000)
    $inv1 = $service->createInvoice($this->store, $business, 'monthly', 'HEMAT50');
    expect((float) $inv1->discount_amount)->toBe(75000.0)
        ->and((float) $inv1->amount)->toBe(124000.0)
        ->and($promo->fresh()->used_count)->toBe(1);

    // Second redemption fails because usage_limit = 1
    expect(fn () => $service->createInvoice($this->store, $business, 'monthly', 'HEMAT50'))
        ->toThrow(Exception::class);
});

test('gateway webhook verifies signature and handles repeated paid callbacks idempotently', function () {
    $business = Plan::where('slug', 'business')->firstOrFail();
    $service = app(SubscriptionService::class);
    $invoice = $service->createInvoice($this->store, $business, 'monthly');

    $this->postJson('/webhooks/subscription-gateway/midtrans', [])->assertNotFound();
    config(['services.midtrans.client_key' => 'test-client', 'services.midtrans.is_production' => false, 'services.midtrans.signature_secret_key' => 'test-secret', 'services.midtrans.server_key' => 'different-key']);
    $payload = [
        'order_id' => $invoice->invoice_number,
        'transaction_id' => 'GW-REF-123',
        'status_code' => '200',
        'transaction_status' => 'settlement',
        'gross_amount' => (string) $invoice->amount,
        'signature_key' => 'invalid',
    ];
    $this->postJson(route('webhooks.midtrans'), $payload)->assertUnauthorized();
    Http::fake(['*/status' => Http::response(collect($payload)->except('signature_key')->all())]);
    $payload['signature_key'] = hash('sha512', $invoice->invoice_number.'200'.$invoice->amount.'test-secret');
    $this->postJson(route('webhooks.midtrans'), $payload)->assertOk();
    $firstEnd = $this->store->fresh()->subscription_ends_at;
    expect($invoice->fresh()->status)->toBe('paid')
        ->and($this->store->fresh()->plan)->toBe('business');

    // Duplicate callback must not extend subscription again
    $this->postJson(route('webhooks.midtrans'), $payload)->assertOk();

    expect($this->store->fresh()->subscription_ends_at->equalTo($firstEnd))->toBeTrue()
        ->and(Subscription::withoutGlobalScopes()->where('store_id', $this->store->id)->where('status', 'active')->count())->toBe(1);
});

test('platform analytics matches commercial test data and excludes internal store', function () {
    $business = Plan::where('slug', 'business')->firstOrFail();
    $service = app(SubscriptionService::class);

    $inv = $service->createInvoice($this->store, $business, 'monthly');
    $service->confirmPayment($inv, $this->superAdmin);

    // Internal store should not affect MRR
    $internalInv = $service->createInvoice($this->platformStore, $business, 'monthly');
    $service->confirmPayment($internalInv, $this->superAdmin);

    $business->update(['price_monthly' => 999000]);
    DB::enableQueryLog();
    $analytics = app(PlatformAnalyticsService::class)->getAnalytics();

    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    expect(count($queries))->toBeLessThan(30)
        ->and($analytics['trend_12m'][11]['net_revenue'])->toEqual(199000);
    expect($analytics['mrr'])->toBe(199000.0)
        ->and($analytics['arr'])->toBe(199000.0 * 12)
        ->and($analytics['paid_stores_count'])->toBe(1)
        ->and($analytics['arpu'])->toBe(199000.0)
        ->and(count($analytics['trend_12m']))->toBe(12);
});

test('early renewal counts in the month of expiry', function () {
    $this->travelTo(now()->setDate(2026, 1, 15));
    $plan = Plan::where('slug', 'business')->firstOrFail();
    $service = app(SubscriptionService::class);
    $service->confirmPayment($service->createInvoice($this->store, $plan, 'monthly'));
    $this->travel(5)->days();
    $service->confirmPayment($service->createInvoice($this->store->fresh(), $plan, 'monthly'));
    $this->travel(14)->days();
    expect(app(PlatformAnalyticsService::class)->getAnalytics()['renewal_rate'])->toEqual(100);
});

test('failed reminder rolls back its delivery log', function () {
    $this->store->update(['subscription_ends_at' => now()->addDay()]);
    Reminder::creating(fn () => throw new RuntimeException('failed delivery'));
    expect(fn () => app(SubscriptionReminderService::class)->sendDueReminders())->toThrow(RuntimeException::class, 'failed delivery');
    $this->assertDatabaseCount('subscription_reminder_logs', 0);
});

test('subscription reminders run daily without overlapping', function () {
    $event = collect(Schedule::events())->first(fn ($event) => str_contains($event->command ?? '', 'semapon:send-subscription-reminders'));
    expect($event?->expression)->toBe('0 0 * * *')->and($event->withoutOverlapping)->toBeTrue();
});

test('trial reminders respect subscription expiry precedence', function () {
    $this->store->update(['subscription_ends_at' => now()->addDays(20), 'trial_ends_at' => now()->addDays(3)]);
    $service = app(SubscriptionReminderService::class);
    expect($service->sendDueReminders()['total_sent'])->toBe(0);
    $this->store->update(['subscription_ends_at' => null]);
    expect($service->sendDueReminders()['h_3'])->toBe(1);
});

test('legacy invoices use the linked subscription period and annual net amount', function () {
    $plan = Plan::where('slug', 'business')->firstOrFail();
    $service = app(SubscriptionService::class);
    $invoice = $service->createInvoice($this->store, $plan, 'yearly');
    $service->confirmPayment($invoice);
    $invoice->refresh()->update(['period_starts_at' => null, 'period_ends_at' => null, 'status' => 'refunded', 'refunded_amount' => 12000]);
    expect(app(PlatformAnalyticsService::class)->getAnalytics()['mrr'])->toEqual(((float) $invoice->amount - 12000) / 12);
});

test('dashboard and analytics display the same verified monthly revenue after a price change', function () {
    $plan = Plan::where('slug', 'business')->firstOrFail();
    $service = app(SubscriptionService::class);
    $invoice = $service->createInvoice($this->store, $plan, 'yearly');
    $service->confirmPayment($invoice);
    $plan->update(['price_monthly' => 999000, 'price_yearly' => 9990000]);
    $expected = 'Rp '.number_format((float) $invoice->amount / 12, 0, ',', '.');

    foreach (['superadmin.dashboard', 'superadmin.analytics'] as $routeName) {
        app(TenantContext::class)->clear();
        $this->actingAs($this->superAdmin)->get(route($routeName))
            ->assertOk()->assertSeeInOrder(['MRR Terverifikasi', $expected])->assertDontSee('Estimasi MRR');
    }
});
