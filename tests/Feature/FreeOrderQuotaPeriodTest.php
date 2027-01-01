<?php

use App\Livewire\Order\CreateOrder;
use App\Models\Customer;
use App\Models\CustomerDevice;
use App\Models\ServiceOrder;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

test('free order quota resets on month rollover and stays isolated across stores', function () {
    $database = DB::connection()->getDatabaseName();
    if (! app()->environment('testing') || DB::getDriverName() !== 'mysql' || ! preg_match('/^semapon_test_(?:subscription|orders)_[a-f0-9]+$/D', $database)) {
        $this->markTestSkipped('Memerlukan skema uji terpisah di MySQL.');
    }

    config(['semapon.free_monthly_order_limit' => 50]);
    $this->travelTo(Carbon::parse('2028-05-31 23:55:00'));

    $setupStore = function (string $label): array {
        $owner = User::factory()->create();
        $store = Store::factory()->create([
            'owner_id' => $owner->id,
            'status' => 'active',
            'is_internal' => false,
            'plan' => 'business',
            'trial_ends_at' => null,
            'subscription_ends_at' => now()->subYear(),
        ]);
        StoreMembership::create([
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'role' => 'owner',
            'status' => 'active',
        ]);
        $customer = Customer::create([
            'store_id' => $store->id,
            'name' => 'Pelanggan '.$label,
            'phone' => '081234567'.str_pad((string) random_int(100, 999), 3, '0', STR_PAD_LEFT),
        ]);
        $device = CustomerDevice::create([
            'store_id' => $store->id,
            'customer_id' => $customer->id,
            'brand' => 'Xiaomi',
            'model' => '13',
            'device_type' => 'smartphone',
        ]);

        return [$owner, $store, $customer, $device];
    };

    $submitOrder = function (User $user, Store $store, Customer $customer, CustomerDevice $device, string $complaint): ?string {
        app(TenantContext::class)->clear();
        session(['active_store_id' => $store->id]);

        $screen = Livewire::actingAs($user)->test(CreateOrder::class)
            ->set('is_new_customer', false)
            ->set('customer_id', $customer->id)
            ->set('customer_device_id', $device->id)
            ->set('complaints', $complaint)
            ->set('estimated_cost', 100000)
            ->set('down_payment', 0)
            ->call('storeOrder')
            ->assertHasNoErrors();

        $events = collect($screen->effects['dispatches'] ?? []);
        $limit = $events->firstWhere('name', 'plan-limit');
        $toast = $events->firstWhere('name', 'toast');

        return $limit['params']['feature'] ?? $toast['params'][0]['title'] ?? null;
    };

    [$ownerA, $storeA, $customerA, $deviceA] = $setupStore('Toko A');
    [$ownerB, $storeB, $customerB, $deviceB] = $setupStore('Toko B');

    for ($i = 0; $i < 50; $i++) {
        ServiceOrder::create([
            'store_id' => $storeA->id,
            'customer_id' => $customerA->id,
            'customer_device_id' => $deviceA->id,
            'created_by' => $ownerA->id,
            'complaints' => 'Order Mei '.$i,
            'status' => 'received',
        ]);
    }

    expect($storeA->usesFreePlan())->toBeTrue()
        ->and($storeA->monthlyOrdersCount())->toBe(50)
        ->and($storeA->canCreateOrder())->toBeFalse()
        ->and($storeB->usesFreePlan())->toBeTrue()
        ->and($storeB->monthlyOrdersCount())->toBe(0)
        ->and($storeB->canCreateOrder())->toBeTrue();

    expect($submitOrder($ownerA, $storeA, $customerA, $deviceA, 'Order ke-51 Mei'))->toBe('orders')
        ->and($storeA->monthlyOrdersCount())->toBe(50);

    expect($submitOrder($ownerB, $storeB, $customerB, $deviceB, 'Order ke-1 Toko B Mei'))->toBe('Nota Servis Diterbitkan!')
        ->and($storeB->monthlyOrdersCount())->toBe(1)
        ->and($storeA->monthlyOrdersCount())->toBe(50);

    $this->travelTo(Carbon::parse('2028-06-01 00:05:00'));

    expect($storeA->monthlyOrdersCount())->toBe(0)
        ->and($storeA->canCreateOrder())->toBeTrue()
        ->and($storeB->monthlyOrdersCount())->toBe(0)
        ->and($storeB->canCreateOrder())->toBeTrue();

    expect($submitOrder($ownerA, $storeA, $customerA, $deviceA, 'Order ke-1 Juni'))->toBe('Nota Servis Diterbitkan!')
        ->and($storeA->monthlyOrdersCount())->toBe(1)
        ->and(ServiceOrder::withoutGlobalScopes()->where('store_id', $storeA->id)->count())->toBe(51)
        ->and($storeB->monthlyOrdersCount())->toBe(0);
});
