<?php

namespace App\Console\Commands;

use App\Models\SubscriptionPayment;
use App\Services\MidtransReconciliation;
use App\Services\MidtransService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReconcileMidtrans extends Command
{
    protected $signature = 'semapon:reconcile-midtrans {--limit=100}';

    protected $description = 'Sinkronkan invoice dan koreksi pembayaran Midtrans';

    public function handle(MidtransReconciliation $reconciliation, MidtransService $midtrans): int
    {
        if (! $midtrans->isConfigured()) {
            $this->warn('Midtrans belum dikonfigurasi.');

            return self::FAILURE;
        }

        $query = SubscriptionPayment::withoutGlobalScopes()->where('gateway_name', 'midtrans');
        (clone $query)->where('status', 'pending')->whereNull('snap_token')->where('due_at', '<=', now())
            ->update(['status' => 'expired']);

        $payments = $query->where(function (Builder $query): void {
            $query->whereNull('reconcile_at')->orWhere('reconcile_at', '<=', now());
        })->where(function (Builder $query): void {
            $query->where(function (Builder $query): void {
                $query->where('status', 'pending')->whereNotNull('snap_token');
            })->orWhere(function (Builder $query): void {
                $query->whereIn('status', ['cancelled', 'expired', 'failed'])
                    ->whereNotNull('snap_token')
                    ->where('created_at', '>=', now()->subDays(7))
                    ->where(function (Builder $query): void {
                        $query->whereNull('midtrans_status')->orWhereNotIn('midtrans_status', ['cancel', 'expire']);
                    });
            })->orWhere(function (Builder $query): void {
                $query->whereIn('status', ['paid', 'refunded'])->whereNotNull('gateway_reference')
                    ->where('paid_at', '>=', now()->subDays(180));
            });
        })->orderBy('reconcile_at')->orderBy('id')->limit(max(1, min(500, (int) $this->option('limit'))))->get();

        $failed = 0;
        $deferred = 0;
        foreach ($payments as $payment) {
            try {
                if ($reconciliation->sync($payment, 'scheduler') === null) {
                    $deferred++;
                }
            } catch (Throwable $exception) {
                $failed++;
                $payment->update(['reconcile_at' => now()->addMinutes(10)]);
                Log::error('Rekonsiliasi Midtrans gagal', ['payment_id' => $payment->id, 'error' => $exception::class]);
            }
        }
        $this->info("Diperiksa {$payments->count()} invoice. Ditunda {$deferred}. Gagal {$failed}.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
