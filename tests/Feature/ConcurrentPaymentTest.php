<?php

use App\Models\CashTransaction;
use App\Models\Customer;
use App\Models\CustomerDevice;
use App\Models\ServiceOrder;
use App\Models\Store;
use App\Services\FinanceService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;

uses(DatabaseMigrations::class);

function concurrentOrderPayment(string $id, string $database): Closure
{
    return static function () use ($id, $database): string {
        if (! app()->environment('testing') || DB::connection()->getDatabaseName() !== $database) {
            throw new RuntimeException('Expected an isolated test database.');
        }
        $copy = ServiceOrder::findOrFail($id);
        usleep(250000);

        return app(FinanceService::class)->recordOrderPayment($copy, 100000)->payment_number;
    };
}

test('payments loaded from the same order version preserve every receipt and cash entry', function () {
    $store = Store::factory()->create();
    $customer = Customer::factory()->create(['store_id' => $store->id]);
    $device = CustomerDevice::create([
        'store_id' => $store->id, 'customer_id' => $customer->id,
        'brand' => 'Apple', 'model' => '13', 'device_type' => 'smartphone',
    ]);
    $order = ServiceOrder::create([
        'store_id' => $store->id, 'customer_id' => $customer->id, 'customer_device_id' => $device->id,
        'created_by' => $store->owner_id, 'complaints' => 'LCD', 'total_cost' => 300000,
    ]);
    $id = $order->id;
    $database = DB::connection()->getDatabaseName();
    if (DB::getDriverName() === 'mysql' && str_starts_with($database, 'semapon_test_')) {
        $record = concurrentOrderPayment($id, $database);
        $numbers = Concurrency::driver('process')->run([$record, $record, $record]);
    } else {
        $copies = [$order->fresh(), $order->fresh(), $order->fresh()];
        $numbers = array_map(fn (ServiceOrder $copy): string => app(FinanceService::class)->recordOrderPayment($copy, 100000)->payment_number, $copies);
    }

    expect(array_unique($numbers))->toHaveCount(3)
        ->and((float) $order->fresh()->paid_amount)->toBe(300000.0)
        ->and($order->fresh()->payment_status)->toBe('paid')
        ->and((float) CashTransaction::where('store_id', $store->id)->sum('amount'))->toBe(300000.0);
});
