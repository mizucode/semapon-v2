<?php

use App\Livewire\Order\OrderIndex;
use App\Models\Customer;
use App\Models\CustomerDevice;
use App\Models\ServiceOrder;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(DatabaseMigrations::class);

test('order statistics respect store, technician and committed changes while searches reuse counts', function () {
    $owner = User::factory()->create();
    $tech = User::factory()->create();
    $store = Store::factory()->create(['owner_id' => $owner->id]);
    $other = Store::factory()->create();
    $membership = StoreMembership::create([
        'store_id' => $store->id, 'user_id' => $owner->id, 'role' => 'owner', 'status' => 'active',
    ]);
    $this->actingAs($owner);
    session(['active_store_id' => $store->id]);
    app(TenantContext::class)->setStore($store, $membership);
    $customer = Customer::factory()->create(['store_id' => $store->id, 'name' => 'Sari', 'phone' => '08123456789']);
    $device = CustomerDevice::create([
        'store_id' => $store->id, 'customer_id' => $customer->id,
        'brand' => 'Apple', 'model' => 'iPhone 13', 'imei' => '98765', 'device_type' => 'smartphone',
    ]);
    $stats = fn (?string $techId = null): array => ServiceOrder::cachedStatistics($store->id, $techId);
    expect($stats()['total_month'])->toBe(0);
    $order = ServiceOrder::create([
        'store_id' => $store->id, 'customer_id' => $customer->id, 'customer_device_id' => $device->id,
        'created_by' => $owner->id, 'complaints' => 'LCD', 'status' => 'received',
    ]);
    expect($stats()['total_active'])->toBe(1)
        ->and($stats($tech->id)['total_active'])->toBe(0);
    app(TenantContext::class)->setStore($other);
    expect(ServiceOrder::cachedStatistics($other->id, null)['total_month'])->toBe(0);
    app(TenantContext::class)->setStore($store, $membership);
    $list = Livewire::test(OrderIndex::class);
    DB::enableQueryLog();
    foreach (['Sari', '08123', 'Apple', 'iPhone 13', '98765', $order->order_number] as $term) {
        $list->set('search', $term)->assertSee($order->order_number);
    }
    $list->set('search', 'no-match')->assertDontSee($order->order_number);
    expect(collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'active_count')))->toBeEmpty();
    DB::disableQueryLog();

    DB::transaction(fn () => $order->update(['technician_id' => $tech->id, 'status' => 'ready_for_pickup']));
    expect($stats($tech->id)['waiting_pickup'])->toBe(1)
        ->and($stats()['total_active'])->toBe(0);
    DB::beginTransaction();
    $order->update(['status' => 'completed', 'completed_at' => now()]);
    expect($stats()['completed_today'])->toBe(1);
    DB::rollBack();
    expect($stats()['waiting_pickup'])->toBe(1);
    $order->refresh()->delete();
    expect($stats()['total_month'])->toBe(0);
});
