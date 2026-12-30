<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class DocumentSequence
{
    public function next(string $prefix, ?string $storeId = null): string
    {
        return DB::transaction(function () use ($prefix, $storeId): string {
            $scope = $prefix.($storeId ?? 'global');
            DB::table('document_sequences')->upsert([['scope' => $scope]], ['scope'], ['scope']);
            $counter = DB::table('document_sequences')->where('scope', $scope);
            $last = (int) $counter->lockForUpdate()->value('last_number');

            if ($last === 0) {
                $column = $storeId ? 'payment_number' : 'invoice_number';
                $existing = $storeId
                    ? DB::table('payments')->where('store_id', $storeId)
                    : DB::table('subscription_payments');
                foreach ($existing->where($column, 'like', $prefix.'%')->pluck($column) as $number) {
                    $suffix = substr($number, strlen($prefix));
                    if (ctype_digit($suffix)) {
                        $last = max($last, (int) $suffix);
                    }
                }
            }

            $counter->update(['last_number' => $last + 1]);

            return $prefix.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
        }, 3);
    }
}
