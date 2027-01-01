<?php

use App\Livewire\Subscription\SubscriptionManager;
use App\Livewire\SuperAdmin\InvoiceManager;
use App\Livewire\SuperAdmin\PaymentManager;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    session()->put('auth.password_confirmed_at', now()->timestamp);
});

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(PlanSeeder::class);
    Plan::where('slug', 'business')->update(['price_monthly' => 199000, 'price_yearly' => 1990000]);

    $this->superAdmin = User::factory()->create(['email' => 'sa-p3@semapon.test']);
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

    $this->owner = User::factory()->create(['email' => 'owner-p3@semapon.test']);
    $this->store = Store::factory()->create([
        'name' => 'Toko Billing P3',
        'slug' => 'toko-billing-p3',
        'owner_id' => $this->owner->id,
        'plan' => 'starter',
        'status' => 'active',
    ]);
    $this->ownerMembership = StoreMembership::create([
        'store_id' => $this->store->id,
        'user_id' => $this->owner->id,
        'role' => 'owner',
        'status' => 'active',
    ]);
});

test('super admin invoices and payments routes reject non-superadmin roles', function () {
    foreach (['superadmin.invoices', 'superadmin.payments'] as $routeName) {
        app(TenantContext::class)->clear();
        $this->actingAs($this->superAdmin)->get(route($routeName))->assertStatus(200);

        app(TenantContext::class)->clear();
        $this->actingAs($this->owner)->get(route($routeName))->assertStatus(403);
    }
});

test('invoice amount stays immutable when plan price changes and double verification is blocked', function () {
    $business = Plan::where('slug', 'business')->firstOrFail();
    $service = app(SubscriptionService::class);

    $invoice = $service->createInvoice($this->store, $business, 'monthly');
    expect((float) $invoice->amount)->toBe(199000.0)
        ->and($invoice->plan_name_snapshot)->toBe('Business');

    // Plan price changes after invoice is issued
    $business->update(['price_monthly' => 299000]);
    expect((float) $invoice->fresh()->amount)->toBe(199000.0);

    $this->actingAs($this->superAdmin);
    Livewire::test(PaymentManager::class)->assertDontSee('verifyPayment')->assertDontSee('openRejectModal');
    expect(method_exists(PaymentManager::class, 'verifyPayment'))->toBeFalse();
    $service->handleGatewayCallback('midtrans', $invoice->invoice_number, 'reference', 'paid', (float) $invoice->amount);

    expect($invoice->fresh()->status)->toBe('paid')
        ->and($invoice->fresh()->verified_by)->toBeNull()
        ->and($this->store->fresh()->plan)->toBe('business');

    $firstEnd = $this->store->fresh()->subscription_ends_at;

    $service->handleGatewayCallback('midtrans', $invoice->invoice_number, 'reference', 'paid', (float) $invoice->amount);

    expect($this->store->fresh()->subscription_ends_at->equalTo($firstEnd))->toBeTrue()
        ->and(Subscription::withoutGlobalScopes()->where('store_id', $this->store->id)->where('status', 'active')->count())->toBe(1);
});

test('failed and cancelled invoices do not activate plan and cannot be verified later', function () {
    $pro = Plan::where('slug', 'pro')->firstOrFail();
    $service = app(SubscriptionService::class);

    $inv1 = $service->createInvoice($this->store, $pro, 'monthly');

    $this->actingAs($this->superAdmin);

    $service->handleGatewayCallback('midtrans', $inv1->invoice_number, 'failed-payment', 'failed', 0);

    expect($inv1->fresh()->status)->toBe('failed')
        ->and($this->store->fresh()->plan)->toBe('starter');

    $inv2 = $service->createInvoice($this->store, $pro, 'monthly');
    Livewire::test(InvoiceManager::class)
        ->call('openCancelModal', $inv2->id)
        ->set('cancelReason', 'Salah pilih paket')
        ->call('confirmCancel');

    expect($inv2->fresh()->status)->toBe('cancelled')
        ->and(fn () => $service->confirmPayment($inv2->fresh(), $this->superAdmin))->toThrow(Exception::class);
});

test('refund reduces net monthly revenue and excludes internal store payments', function () {
    $business = Plan::where('slug', 'business')->firstOrFail();
    $service = app(SubscriptionService::class);

    $commercialInv = $service->createInvoice($this->store, $business, 'monthly');
    $service->confirmPayment($commercialInv, $this->superAdmin);

    // Internal store invoice must not be counted in revenue
    $internalInv = $service->createInvoice($this->platformStore, $business, 'monthly');
    $service->confirmPayment($internalInv, $this->superAdmin);

    $summaryBefore = $service->getMonthlyRevenueSummary();
    expect($summaryBefore['gross'])->toBe(199000.0)
        ->and($summaryBefore['net'])->toBe(199000.0);

    $this->actingAs($this->superAdmin);
    Livewire::test(PaymentManager::class)
        ->set('statusFilter', 'paid')
        ->call('openRefundModal', $commercialInv->id)
        ->set('refundAmount', '50000')
        ->set('refundReference', 'REF-001')
        ->set('refundReason', 'Koreksi kelebihan transfer')
        ->call('confirmRefund');

    $summaryAfter = $service->getMonthlyRevenueSummary();
    expect($commercialInv->fresh()->status)->toBe('refunded')
        ->and((float) $commercialInv->fresh()->refunded_amount)->toBe(50000.0)
        ->and($summaryAfter['gross'])->toBe(199000.0)
        ->and($summaryAfter['refunds'])->toBe(50000.0)
        ->and($summaryAfter['net'])->toBe(149000.0);
});

test('checkout only offers Midtrans while historical proofs remain private', function () {
    Storage::fake('local');
    $business = Plan::where('slug', 'business')->firstOrFail();

    $this->actingAs($this->owner);
    app(TenantContext::class)->setStore($this->store, $this->ownerMembership);

    PlatformSetting::setValue('bank_account_number', '81234560001');
    config(['services.midtrans.server_key' => 'test', 'services.midtrans.client_key' => 'test']);

    Livewire::test(SubscriptionManager::class)
        ->call('selectPlan', $business->id)
        ->call('generateInvoice')
        ->assertDontSee('81234560001')->assertDontSee('Kirim Bukti')->assertDontSee('Simulasi Bayar')
        ->assertSee('Pilih Metode Pembayaran')->assertHasNoErrors();

    $invoice = SubscriptionPayment::where('store_id', $this->store->id)->firstOrFail();
    expect($invoice->proof_image)->toBeNull()
        ->and($invoice->payment_method)->toBe('midtrans')
        ->and(method_exists(SubscriptionManager::class, 'uploadProof'))->toBeFalse()
        ->and(method_exists(SubscriptionManager::class, 'simulatePay'))->toBeFalse();

    $invoice->update(['proof_image' => UploadedFile::fake()->image('legacy.jpg')->store('subscription-proofs/'.$this->store->id, 'local')]);
    $this->get(route('documents.proof', $invoice->id))->assertOk();
    $this->actingAs($this->superAdmin)->get(route('documents.proof', $invoice->id))->assertOk();
    $otherOwner = User::factory()->create();
    $otherStore = Store::factory()->create(['owner_id' => $otherOwner->id]);
    StoreMembership::create(['store_id' => $otherStore->id, 'user_id' => $otherOwner->id, 'role' => 'owner', 'status' => 'active']);
    app(TenantContext::class)->clear();
    $this->actingAs($otherOwner)->get(route('documents.proof', $invoice->id))->assertNotFound();
    $this->app['auth']->logout();
    $this->get(route('documents.proof', $invoice->id))->assertRedirect(route('login'));

});

test('revoking the platform role blocks refund actions on an open payment screen', function () {
    $plan = Plan::where('slug', 'business')->firstOrFail();
    $invoice = app(SubscriptionService::class)->createInvoice($this->store, $plan);
    $this->actingAs($this->superAdmin);
    $screen = Livewire::test(PaymentManager::class);
    $this->superAdmin->memberships()->where('role', 'super_admin')->update(['role' => 'owner']);
    $screen->call('openRefundModal', $invoice->id)->assertForbidden();
    expect($invoice->fresh()->status)->toBe('pending');
});

test('existing transfer proofs move to private storage and migration can resume', function () {
    $public = Storage::fake('public');
    $private = Storage::fake('local');
    $invoice = app(SubscriptionService::class)->createInvoice($this->store, Plan::where('slug', 'business')->firstOrFail());
    $path = 'subscription-proofs/'.$this->store->id.'/legacy.jpg';
    $invoice->update(['proof_image' => $path]);
    $public->put($path, 'existing proof');
    $migration = require database_path('migrations/2026_12_30_184159_move_store_documents_to_private_storage.php');
    $migration->up();
    $migration->up();
    $public->assertMissing($path);
    expect($private->get($path))->toBe('existing proof');
});

test('super admin reviews late midtrans payments and syncs an external refund', function () {
    config(['services.midtrans.is_production' => false, 'services.midtrans.server_key' => 'test-server', 'services.midtrans.client_key' => 'test-client']);
    $service = app(SubscriptionService::class);
    $plan = Plan::where('slug', 'business')->firstOrFail();
    $invoice = $service->createInvoice($this->store, $plan);
    $service->createInvoice($this->store, $plan);
    $status = ['order_id' => $invoice->invoice_number, 'transaction_id' => 'late-reference', 'gross_amount' => $invoice->amount];
    Http::fakeSequence()->push($status + ['transaction_status' => 'settlement'])->push($status + ['transaction_status' => 'refund']);
    $this->actingAs($this->superAdmin);
    Livewire::test(PaymentManager::class)
        ->call('syncPayment', $invoice->id)
        ->set('statusFilter', 'review')
        ->assertSee($invoice->invoice_number)
        ->call('syncPayment', $invoice->id)
        ->assertDontSee($invoice->invoice_number);
    expect($invoice->refresh()->payment_review)->toBeNull()
        ->and($invoice->status)->toBe('cancelled');
});
