<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

trait AppliesPayments
{
    /** Bill e payment boshay (lock diye). Error hole message dey, nahole null */
    protected function applyPayment(string $billTable, string $totalCol, string $paidCol, int $id, float $amount, string $payTable, string $fk, array $payRow): ?string
    {
        $err = null;

        DB::transaction(function () use ($billTable, $totalCol, $paidCol, $id, $amount, $payTable, $fk, $payRow, &$err) {
            $b = DB::table($billTable)->where('id', $id)->lockForUpdate()->first();
            if (! $b) {
                $err = 'Bill paoa jayni.';
                return;
            }
            $due = round((float) $b->$totalCol - (float) $b->$paidCol, 2);
            if ($amount <= 0 || $amount > $due + 0.001) {
                $err = 'Payment due (৳ ' . number_format($due, 2) . ') er moddhe hote hobe.';
                return;
            }

            DB::table($payTable)->insert($payRow + [$fk => $id, 'amount' => $amount, 'created_at' => now(), 'updated_at' => now()]);
            $paid = round((float) $b->$paidCol + $amount, 2);
            DB::table($billTable)->where('id', $id)->update([
                $paidCol => $paid,
                'status' => $paid >= (float) $b->$totalCol - 0.001 ? 'paid' : 'partial',
                'updated_at' => now(),
            ]);
        });

        Cache::forget('dash_finance_cards');
        return $err;
    }
}
