<?php

namespace App\Services;

use App\Models\Reseller;
use App\Models\ResellerTransaction;
use Illuminate\Support\Facades\DB;

class Wallet
{
    public static function credit(int $resellerId, float $amount, string $method, ?string $reference = null, ?string $note = null, ?string $by = null): ResellerTransaction
    {
        $txn = self::apply('credit', $resellerId, $amount, $method, $reference, $note, $by, false);

        try {
            ResellerBilling::unblockIfPositive($resellerId);
        } catch (\Throwable $e) {
            report($e);
        }

        return $txn;
    }

    /** $allowNegative false hole balance kom hole RuntimeException dey */
    public static function debit(int $resellerId, float $amount, string $method, ?string $reference = null, ?string $note = null, ?string $by = null, bool $allowNegative = false): ResellerTransaction
    {
        $txn = self::apply('debit', $resellerId, $amount, $method, $reference, $note, $by, $allowNegative);

        if (! $allowNegative) {
            try {
                ResellerBilling::blockIfNegative($resellerId);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $txn;
    }

    private static function apply(string $type, int $resellerId, float $amount, string $method, ?string $reference, ?string $note, ?string $by, bool $allowNegative): ResellerTransaction
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new \RuntimeException('Amount 0 er beshi hote hobe.');
        }

        return DB::transaction(function () use ($type, $resellerId, $amount, $method, $reference, $note, $by, $allowNegative) {
            $r = Reseller::lockForUpdate()->findOrFail($resellerId);

            if ($reference !== null && ResellerTransaction::where('method', $method)->where('reference', $reference)->exists()) {
                throw new \RuntimeException('Ei reference/TrxID age-i use hoyeche.');
            }

            $new = $type === 'credit' ? round($r->balance + $amount, 2) : round($r->balance - $amount, 2);
            if ($new < 0 && ! $allowNegative) {
                throw new \RuntimeException('Balance kom. Ekhon balance: ৳ ' . number_format($r->balance, 2));
            }

            $r->update(['balance' => $new]);

            return ResellerTransaction::create([
                'reseller_id' => $r->id,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $new,
                'method' => $method,
                'reference' => $reference,
                'note' => $note,
                'created_by' => $by,
            ]);
        });
    }
}
