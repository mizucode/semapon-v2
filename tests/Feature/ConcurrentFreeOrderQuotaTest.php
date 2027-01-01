<?php

use App\Models\Customer;
use App\Models\CustomerDevice;
use App\Models\ServiceOrder;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

test('two store members competing for the final free order can still browse after one succeeds', function () {
    $database = DB::connection()->getDatabaseName();
    if (! app()->environment('testing') || DB::getDriverName() !== 'mysql' || ! preg_match('/^semapon_test_(?:subscription|orders)_[a-f0-9]+$/D', $database)) {
        $this->markTestSkipped('Memerlukan skema uji terpisah di MySQL 8 dengan performance_schema.');
    }

    config(['semapon.free_monthly_order_limit' => 50]);
    $this->travelTo(Carbon::parse('2028-05-15 12:00:00'));
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $store = Store::factory()->create(['owner_id' => $owner->id, 'status' => 'active', 'is_internal' => false, 'plan' => 'business', 'trial_ends_at' => null, 'subscription_ends_at' => now()->subYear()]);
    foreach (['owner' => $owner, 'admin' => $admin] as $role => $user) {
        StoreMembership::create(['store_id' => $store->id, 'user_id' => $user->id, 'role' => $role, 'status' => 'active']);
    }
    $customer = Customer::create(['store_id' => $store->id, 'name' => 'Pelanggan Kuota', 'phone' => '081234567890']);
    $device = CustomerDevice::create(['store_id' => $store->id, 'customer_id' => $customer->id, 'brand' => 'Xiaomi', 'model' => '13', 'device_type' => 'smartphone']);
    for ($i = 1; $i < 50; $i++) {
        ServiceOrder::create(['store_id' => $store->id, 'customer_id' => $customer->id, 'customer_device_id' => $device->id, 'created_by' => $owner->id, 'complaints' => 'Order awal', 'status' => 'received']);
    }
    expect($store->usesFreePlan())->toBeTrue()->and($store->getMonthlyOrderLimit())->toBe(50)->and($store->monthlyOrdersCount())->toBe(49);

    $worker = <<<'PHP'
    require 'vendor/autoload.php';
    $app = require 'bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    if (!app()->environment('testing') || Illuminate\Support\Facades\DB::connection()->getDatabaseName() !== $argv[1]) {
        exit(2);
    }
    Illuminate\Support\Carbon::setTestNow('2028-05-15 12:00:00');
    config(['semapon.free_monthly_order_limit'=>50, 'session.driver'=>'array', 'cache.default'=>'array']);
    $user = App\Models\User::findOrFail($argv[2]);
    session(['active_store_id'=>$argv[3]]);
    $screen = Livewire\Livewire::actingAs($user)->test(App\Livewire\Order\CreateOrder::class)
        ->set('is_new_customer',false)->set('customer_id',$argv[4])->set('customer_device_id',$argv[5])
        ->set('complaints','Pengajuan '.$user->id)->set('estimated_cost',100000)->set('down_payment',0)
        ->call('storeOrder')->assertHasNoErrors();
    $events = collect($screen->effects['dispatches'] ?? []);
        $limit = $events->firstWhere('name', 'plan-limit');
        $toast = $events->firstWhere('name', 'toast');
    echo json_encode(['title'=>$limit['params']['feature'] ?? $toast['params'][0]['title'] ?? null,'redirect'=>isset($screen->effects['redirect'])], JSON_THROW_ON_ERROR);
    PHP;

    $processes = [];
    $results = [];
    DB::beginTransaction();
    try {
        Store::withoutGlobalScopes()->lockForUpdate()->findOrFail($store->id);
        foreach ([$owner, $admin] as $user) {
            $process = new Process([PHP_BINARY, '-r', $worker, $database, $user->id, $store->id, $customer->id, $device->id], base_path(), [
                'APP_ENV' => 'testing', 'DB_DATABASE' => $database, 'DB_CONNECTION' => 'mysql', 'DB_URL' => false,
            ]);
            $process->start();
            $processes[$user->id] = $process;
        }
        $deadline = microtime(true) + 15;
        do {
            foreach ($processes as $process) {
                if (! $process->isRunning()) {
                    throw new RuntimeException('Worker berhenti sebelum mengambil lock: '.$process->getErrorOutput().$process->getOutput());
                }
            }
            $waiting = (int) DB::selectOne("SELECT COUNT(DISTINCT w.REQUESTING_THREAD_ID) AS total
                FROM performance_schema.data_lock_waits w
                JOIN performance_schema.data_locks l ON l.ENGINE_LOCK_ID = w.REQUESTING_ENGINE_LOCK_ID
                JOIN performance_schema.threads t ON t.THREAD_ID = w.BLOCKING_THREAD_ID
                WHERE t.PROCESSLIST_ID = CONNECTION_ID() AND l.OBJECT_SCHEMA = ? AND l.OBJECT_NAME = 'stores'", [$database])->total;
            if ($waiting === 2) {
                break;
            }
            usleep(20000);
        } while (microtime(true) < $deadline);
        expect($waiting)->toBe(2);
        DB::commit();
        foreach ($processes as $id => $process) {
            expect($process->wait())->toBe(0, $process->getErrorOutput().$process->getOutput());
            $results[$id] = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        }
    } finally {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        foreach ($processes as $process) {
            $process->stop();
        }
    }

    $saved = ServiceOrder::withoutGlobalScopes()->where('store_id', $store->id)->whereIn('complaints', ['Pengajuan '.$owner->id, 'Pengajuan '.$admin->id])->sole();
    $winner = $saved->created_by;
    $loser = $winner === $owner->id ? $admin->id : $owner->id;
    expect($saved->complaints)->toBe('Pengajuan '.$winner)
        ->and($results[$winner])->toBe(['title' => 'Nota Servis Diterbitkan!', 'redirect' => true])
        ->and($results[$loser])->toBe(['title' => 'orders', 'redirect' => false])
        ->and($store->monthlyOrdersCount())->toBe(50)->and($store->canCreateOrder())->toBeFalse();

    foreach ([$owner, $admin] as $user) {
        app(TenantContext::class)->clear();
        $this->actingAs($user)->withSession(['active_store_id' => $store->id]);
        foreach (['orders.index', 'customers.index', 'inventory.index'] as $menu) {
            $this->get(route($menu))->assertOk();
        }
    }
});
