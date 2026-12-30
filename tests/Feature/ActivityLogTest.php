<?php

use App\Livewire\ActivityLog\ActivityLogIndex;
use App\Models\CashTransaction;
use App\Models\Customer;
use App\Models\CustomerDevice;
use App\Models\Product;
use App\Models\ServiceOrder;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('owner can view and filter unified activity logs across orders, finance, and inventory', function () {
    $owner = User::factory()->create(['name' => 'Owner Toko']);
    $store = Store::factory()->create(['owner_id' => $owner->id]);
    $membership = StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $owner->id,
        'role' => 'owner',
        'status' => 'active',
    ]);

    app(TenantContext::class)->setStore($store, $membership);

    $customer = Customer::create([
        'store_id' => $store->id,
        'name' => 'Budi',
        'phone' => '081234567890',
    ]);
    $device = CustomerDevice::create([
        'store_id' => $store->id,
        'customer_id' => $customer->id,
        'brand' => 'Apple',
        'model' => 'iPhone 13',
    ]);
    $order = ServiceOrder::create([
        'store_id' => $store->id,
        'customer_id' => $customer->id,
        'customer_device_id' => $device->id,
        'order_number' => 'ORD-LOG-0001',
        'status' => 'received',
        'complaints' => 'Baterai drop',
        'created_by' => $owner->id,
    ]);
    $order->updateStatus('in_progress', 'Mulai bongkar unit', $owner->id);

    CashTransaction::create([
        'store_id' => $store->id,
        'user_id' => $owner->id,
        'type' => 'in',
        'amount' => 250000,
        'category' => 'service_income',
        'description' => 'Pembayaran servis ORD-LOG-0001',
    ]);

    $product = Product::create([
        'store_id' => $store->id,
        'name' => 'Baterai iPhone 13 Original',
        'buy_price' => 150000,
        'sell_price' => 300000,
        'stock' => 5,
        'min_stock' => 2,
    ]);
    StockMovement::create([
        'store_id' => $store->id,
        'product_id' => $product->id,
        'user_id' => $owner->id,
        'type' => 'in',
        'quantity' => 5,
        'stock_before' => 0,
        'stock_after' => 5,
        'notes' => 'Restock gudang',
    ]);

    StockMovement::create([
        'store_id' => $store->id,
        'product_id' => $product->id,
        'user_id' => $owner->id,
        'type' => 'out',
        'quantity' => 1,
        'stock_before' => 5,
        'stock_after' => 4,
    ]);

    $this->actingAs($owner)
        ->withSession(['active_store_id' => $store->id])
        ->get(route('activity-logs.index'))
        ->assertOk()
        ->assertSee('Log Aktivitas')
        ->assertSee('ORD-LOG-0001')
        ->assertSee('Rp 250.000')
        ->assertSee('Baterai iPhone 13 Original');

    Livewire::actingAs($owner)
        ->test(ActivityLogIndex::class)
        ->set('category', 'inventory')
        ->assertSee('Baterai iPhone 13 Original')
        ->assertSee('Hari ini')
        ->assertSee('Stok +5')
        ->assertSee('Stok -1')
        ->assertDontSee('Pemasukan Kas')
        ->set('search', 'tidak-ada-hasil')
        ->assertSee('Aktivitas tidak ditemukan');
});

test('technician cannot access activity logs', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create(['owner_id' => $owner->id]);
    $tech = User::factory()->create();
    StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $tech->id,
        'role' => 'technician',
        'status' => 'active',
    ]);

    $this->actingAs($tech)
        ->withSession(['active_store_id' => $store->id])
        ->get(route('activity-logs.index'))
        ->assertForbidden();
});
