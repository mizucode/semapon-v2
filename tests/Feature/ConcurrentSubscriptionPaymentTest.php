<?php

use App\Models\Plan;
use App\Models\Store;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\SubscriptionService;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

test('overlapping payment confirmations grant exactly the purchased periods', function (string $scenario) {
    $database = DB::connection()->getDatabaseName();
    if (! app()->environment('testing') || DB::getDriverName() !== 'mysql' || ! preg_match('/^semapon_test_subscription_[a-f0-9]+$/D', $database)) {
        $this->markTestSkipped('Memerlukan database uji MySQL khusus dengan skema yang sudah dimigrasikan.');
    }

    $this->seed(PlanSeeder::class);
    $plan = Plan::where('slug', 'business')->firstOrFail();
    $this->travelTo(Carbon::parse('2028-01-15 12:00:00'));
    $expiry = now()->endOfMonth()->startOfDay();
    $store = Store::factory()->create(['status' => 'active', 'plan' => $plan->slug, 'subscription_ends_at' => $expiry]);
    $billing = app(SubscriptionService::class);
    $first = $billing->createInvoice($store, $plan);
    $distinct = $scenario === 'two-invoices';
    $second = $distinct ? $billing->createInvoice($store, $plan) : $first;
    $worker = <<<'PHP'
    require 'vendor/autoload.php';
    $app = require 'bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $db = Illuminate\Support\Facades\DB::connection();
    if (!app()->environment('testing') || $db->getDatabaseName() !== $argv[1]) {
        exit(2);
    }
    \Illuminate\Support\Carbon::setTestNow('2028-01-15 12:00:00');
    $invoice = App\Models\SubscriptionPayment::withoutGlobalScopes()->findOrFail($argv[2]);
    $billing = app(App\Services\SubscriptionService::class);
    if ($argv[3] === 'renew') {
        $billing->activateOrRenewManually($invoice->store, $invoice->plan, reason: 'Perpanjangan uji', actor: $invoice->store->owner);
    } elseif ($argv[3] === 'manual') {
        try {
            $billing->confirmPayment($invoice, $invoice->store->owner);
        } catch (Exception $exception) {
            if ($exception->getMessage() !== 'Invoice ini sudah pernah diproses.') {
                throw $exception;
            }
        }
    } else {
        $billing->handleGatewayCallback('test', $invoice->invoice_number, $invoice->id, 'paid', (float) $invoice->amount);
    }
    PHP;

    $processes = [];
    DB::beginTransaction();
    try {
        Store::withoutGlobalScopes()->lockForUpdate()->findOrFail($store->id);
        foreach ([[$first, match ($scenario) {
            'duplicate-callback', 'two-invoices' => 'gateway', 'manual-renewal' => 'renew', default => 'manual'
        }], [$second, 'gateway']] as [$invoice, $method]) {
            $process = new Process([PHP_BINARY, '-r', $worker, $database, $invoice->id, $method], base_path(), [
                'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => $database, 'DB_URL' => false,
            ]);
            $process->start();
            $processes[] = $process;
        }

        $deadline = microtime(true) + 10;
        do {
            foreach ($processes as $process) {
                if (! $process->isRunning()) {
                    throw new RuntimeException('Worker exited before lock contention: '.$process->getErrorOutput().$process->getOutput());
                }
            }
            $waiting = DB::selectOne('SELECT COUNT(DISTINCT w.REQUESTING_THREAD_ID) AS total
                FROM performance_schema.data_lock_waits w JOIN performance_schema.data_locks l
                ON l.ENGINE_LOCK_ID = w.REQUESTING_ENGINE_LOCK_ID WHERE l.OBJECT_SCHEMA = ?', [$database])->total;
            if ((int) $waiting === 2) {
                break;
            }
            usleep(20000);
        } while (microtime(true) < $deadline);
        expect((int) $waiting)->toBe(2);
        DB::commit();

        foreach ($processes as $process) {
            expect($process->wait())->toBe(0, $process->getErrorOutput().$process->getOutput());
        }
    } finally {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        foreach ($processes as $process) {
            $process->stop();
        }
    }

    $paid = SubscriptionPayment::withoutGlobalScopes()->where('store_id', $store->id)->where('status', 'paid')->orderBy('period_starts_at')->get();
    $subscriptions = Subscription::withoutGlobalScopes()->where('store_id', $store->id)->get();
    if ($distinct) {
        expect($first->fresh()->status)->toBe('cancelled')
            ->and($second->fresh()->status)->toBe('paid');
    }
    expect($paid)->toHaveCount(1)
        ->and($paid->sum('amount'))->toEqual($first->amount)
        ->and($subscriptions)->toHaveCount($scenario === 'manual-renewal' ? 2 : $paid->count())
        ->and($subscriptions->where('status', 'active'))->toHaveCount(1);
    $next = $expiry->copy();
    if ($scenario === 'manual-renewal') {
        $expectedEnds = [$next->addMonthNoOverflow()->toDateString(), $next->addMonthNoOverflow()->toDateString()];
        expect($subscriptions->sortBy('ends_at')->map(fn ($sub) => $sub->ends_at->toDateString())->values()->all())->toBe($expectedEnds)
            ->and($store->fresh()->subscription_ends_at->equalTo($next))->toBeTrue();

        return;
    }
    foreach ($paid as $invoice) {
        expect($invoice->period_starts_at->equalTo($next))->toBeTrue();
        $next->addMonthNoOverflow();
        expect($invoice->period_ends_at->equalTo($next))->toBeTrue();
    }
    expect($store->fresh()->subscription_ends_at->equalTo($next))->toBeTrue();
})->with(['duplicate-callback', 'manual-and-callback', 'two-invoices', 'manual-renewal']);
