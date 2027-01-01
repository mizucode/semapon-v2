<?php

use App\Livewire\Order\CreateOrder;
use App\Livewire\Order\OrderIndex;
use App\Livewire\SuperAdmin\PlanManager;
use App\Livewire\SuperAdmin\SubscriptionConsole;
use App\Livewire\Technician\TechnicianIndex;
use App\Models\Customer;
use App\Models\CustomerDevice;
use App\Models\Plan;
use App\Models\ServiceOrder;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\SuperAdminActivityLog;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    session()->put('auth.password_confirmed_at', now()->timestamp);
});

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(PlanSeeder::class);
    Plan::create(['name' => 'Starter', 'slug' => 'starter', 'price_monthly' => 99000]);

    $this->superAdmin = User::factory()->create(['email' => 'sa-p2@semapon.test']);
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

    $this->owner = User::factory()->create(['email' => 'owner-p2@semapon.test']);
    $this->store = Store::factory()->create([
        'name' => 'Toko Uji Tahap 2',
        'slug' => 'toko-uji-tahap-2',
        'owner_id' => $this->owner->id,
        'plan' => 'starter',
        'status' => 'active',
        'trial_ends_at' => now()->addDays(14),
        'subscription_ends_at' => null,
    ]);
    $this->ownerMembership = StoreMembership::create([
        'store_id' => $this->store->id,
        'user_id' => $this->owner->id,
        'role' => 'owner',
        'status' => 'active',
    ]);
});

test('super admin plans and subscriptions routes reject non-superadmin roles', function () {
    foreach (['superadmin.plans', 'superadmin.subscriptions'] as $routeName) {
        app(TenantContext::class)->clear();
        $this->actingAs($this->superAdmin)->get(route($routeName))->assertStatus(200);

        app(TenantContext::class)->clear();
        $this->actingAs($this->owner)->get(route($routeName))->assertStatus(403);
    }
});

test('super admin can create, edit, archive and restore plans with audit log', function () {
    $this->actingAs($this->superAdmin);

    Livewire::test(PlanManager::class)
        ->call('openCreateModal')
        ->set('name', 'Enterprise')
        ->set('slug', 'enterprise')
        ->set('price_monthly', '599000')
        ->set('price_yearly', '5990000')
        ->set('max_technicians', 25)
        ->set('max_orders_monthly', '2000')
        ->set('trial_days', 30)
        ->set('is_recommended', true)
        ->call('savePlan')
        ->assertHasNoErrors();

    $plan = Plan::where('slug', 'enterprise')->first();
    expect($plan)->not->toBeNull()
        ->and($plan->max_technicians)->toBe(25)
        ->and($plan->max_orders_monthly)->toBe(2000)
        ->and($plan->is_recommended)->toBeTrue();

    Livewire::test(PlanManager::class)
        ->call('toggleArchive', $plan->id);

    expect($plan->fresh()->isArchived())->toBeTrue()
        ->and($plan->fresh()->is_active)->toBeFalse();

    Livewire::test(PlanManager::class)
        ->set('statusFilter', 'archived')
        ->call('toggleArchive', $plan->id);

    expect($plan->fresh()->isArchived())->toBeFalse()
        ->and($plan->fresh()->is_active)->toBeTrue();

    expect(SuperAdminActivityLog::whereIn('action', ['plan.created', 'plan.archived', 'plan.restored'])->count())->toBe(3);
});

test('renewing same plan preserves remaining active period and syncs store subscription_ends_at', function () {
    $starter = Plan::where('slug', 'starter')->firstOrFail();
    $initialEnd = now()->addDays(10)->startOfSecond();

    $this->store->update([
        'plan' => 'starter',
        'subscription_ends_at' => $initialEnd,
    ]);

    $service = app(SubscriptionService::class);
    $invoice = $service->createInvoice($this->store, $starter, 'monthly');
    $subscription = $service->confirmPayment($invoice);

    $expectedEnd = $initialEnd->copy()->addMonthNoOverflow();
    expect($subscription->ends_at->equalTo($expectedEnd))->toBeTrue()
        ->and($this->store->fresh()->subscription_ends_at->equalTo($expectedEnd))->toBeTrue();
});

test('changing plan preserves historical service orders and updates quota', function () {
    $pro = Plan::where('slug', 'pro')->firstOrFail();
    $starter = Plan::where('slug', 'starter')->firstOrFail();

    $customer = Customer::create([
        'store_id' => $this->store->id,
        'name' => 'Pelanggan Lama',
        'phone' => '081234567890',
    ]);
    $device = CustomerDevice::create([
        'store_id' => $this->store->id,
        'customer_id' => $customer->id,
        'brand' => 'Samsung',
        'model' => 'A54',
    ]);
    $order = ServiceOrder::create([
        'store_id' => $this->store->id,
        'customer_id' => $customer->id,
        'customer_device_id' => $device->id,
        'created_by' => $this->owner->id,
        'order_number' => 'SRV-OLD-001',
        'complaints' => 'LCD retak',
        'status' => 'received',
    ]);

    $this->actingAs($this->superAdmin);

    Livewire::test(SubscriptionConsole::class)
        ->call('openActionModal', $this->store->id, 'change_plan')
        ->set('selectedPlanId', $pro->id)
        ->set('actionReason', 'Upgrade uji')
        ->call('executeAction')
        ->call('openActionModal', $this->store->id, 'change_plan')
        ->set('selectedPlanId', $starter->id)
        ->set('actionReason', 'Downgrade uji')
        ->call('executeAction');

    expect($this->store->fresh()->plan)->toBe('starter')
        ->and(ServiceOrder::withoutGlobalScopes()->find($order->id))->not->toBeNull();
});

test('server enforces technician limit and monthly order limit from database plan', function () {
    $starter = Plan::where('slug', 'starter')->firstOrFail();
    $starter->update([
        'max_technicians' => 1,
        'max_orders_monthly' => 1,
    ]);

    // Existing active technician fills quota of 1
    $tech1 = User::factory()->create();
    $m1 = StoreMembership::create([
        'store_id' => $this->store->id,
        'user_id' => $tech1->id,
        'role' => 'technician',
        'status' => 'active',
    ]);
    TechnicianProfile::create([
        'store_id' => $this->store->id,
        'user_id' => $tech1->id,
        'membership_id' => $m1->id,
        'specialization' => 'Hardware',
    ]);

    // Second technician is inactive; reactivating must be blocked
    $tech2 = User::factory()->create();
    $m2 = StoreMembership::create([
        'store_id' => $this->store->id,
        'user_id' => $tech2->id,
        'role' => 'technician',
        'status' => 'inactive',
    ]);
    $profile2 = TechnicianProfile::create([
        'store_id' => $this->store->id,
        'user_id' => $tech2->id,
        'membership_id' => $m2->id,
        'specialization' => 'Software',
    ]);

    $this->actingAs($this->owner);
    app(TenantContext::class)->setStore($this->store, $this->ownerMembership);

    Livewire::test(TechnicianIndex::class)
        ->call('editTechnician', $profile2->id)
        ->assertSee("feature: 'technicians', limit: 1", false)->assertDontSee('id="et_membership_status"', false)
        ->call('toggleStatus', $profile2->id)
        ->assertDispatched('plan-limit', feature: 'technicians', limit: 1)->assertNotDispatched('toast');

    expect($m2->fresh()->status)->toBe('inactive');

    Livewire::test(OrderIndex::class)
        ->call('startOrder')
        ->assertRedirect(route('orders.create'))
        ->assertNotDispatched('plan-limit');

    // Create 1 order to hit monthly quota of 1
    $customer = Customer::create([
        'store_id' => $this->store->id,
        'name' => 'Pelanggan Kuota',
        'phone' => '081234567891',
    ]);
    $device = CustomerDevice::create([
        'store_id' => $this->store->id,
        'customer_id' => $customer->id,
        'brand' => 'Xiaomi',
        'model' => 'Redmi Note 12',
    ]);
    ServiceOrder::create([
        'store_id' => $this->store->id,
        'customer_id' => $customer->id,
        'customer_device_id' => $device->id,
        'created_by' => $this->owner->id,
        'order_number' => 'SRV-QUOTA-001',
        'complaints' => 'Baterai drop',
        'status' => 'received',
    ]);

    expect($this->store->canCreateOrder())->toBeFalse();

    Livewire::test(OrderIndex::class)
        ->set('search', 'Tidak ada hasil')
        ->assertDontSee(route('orders.create'), false)
        ->call('startOrder')
        ->assertNoRedirect()
        ->assertDispatched('plan-limit', feature: 'orders', limit: 1)
        ->assertNotDispatched('toast');

    Livewire::test(CreateOrder::class)
        ->set('is_new_customer', false)
        ->set('customer_id', $customer->id)
        ->set('customer_device_id', $device->id)
        ->set('complaints', 'Mati total')
        ->set('estimated_cost', '150000')
        ->set('down_payment', '0')
        ->call('storeOrder')
        ->assertDispatched('plan-limit', feature: 'orders', limit: 1)->assertNotDispatched('toast');

    expect(ServiceOrder::withoutGlobalScopes()->where('store_id', $this->store->id)->count())->toBe(1);
});

test('expired commercial store retains operational access with the configurable free order quota', function () {
    $this->store->update([
        'trial_ends_at' => now()->subDays(10),
        'subscription_ends_at' => now()->subDays(5),
    ]);

    expect($this->store->getSubscriptionState())->toBe('expired')
        ->and($this->store->isOperationalAccessAllowed())->toBeTrue();
    Plan::where('slug', 'free')->update(['max_orders_monthly' => 7]);
    expect($this->store->getMonthlyOrderLimit())->toBe(7);

    $this->actingAs($this->owner)
        ->withSession(['active_store_id' => $this->store->id])
        ->get(route('subscriptions.index'))
        ->assertStatus(200);

    $this->actingAs($this->owner)
        ->withSession(['active_store_id' => $this->store->id])
        ->get(route('orders.index'))
        ->assertOk();

    $this->get(route('subscriptions.index'))->assertOk()->assertSee('Paket Aktif: Gratis')->assertSee('7 per bulan');
    $this->ownerMembership->update(['role' => 'admin']);
    $this->get(route('customers.index'))->assertOk();
    $this->get(route('subscriptions.index'))->assertForbidden();

    // Within 3-day grace period, operational access is still allowed
    $this->store->update([
        'subscription_ends_at' => now()->subDays(1),
    ]);

    expect($this->store->fresh()->getSubscriptionState())->toBe('grace_period')
        ->and($this->store->fresh()->isOperationalAccessAllowed())->toBeTrue();
});
