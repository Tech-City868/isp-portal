<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ResellerFunding
{
    public static function due(object $i): float
    {
        return round((float) $i->fund_amount - (float) $i->discount - (float) $i->paid_amount, 2);
    }

    private static function recordPayment(int $id, float $amount, string $method, ?string $ref, string $date, string $by, bool $creation = false): void
    {
        DB::table('reseller_fund_payments')->insert([
            'invoice_id' => $id, 'type' => 'payment', 'amount' => $amount, 'method' => $method, 'reference' => $ref,
            'paid_date' => $date, 'received_by' => $by, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $i = DB::table('reseller_fund_invoices')->where('id', $id)->first();
        $paid = round((float) $i->paid_amount + $amount, 2);
        $due = round((float) $i->fund_amount - (float) $i->discount - $paid, 2);
        DB::table('reseller_fund_invoices')->where('id', $id)->update([
            'paid_amount' => $paid, 'status' => $due <= 0.004 ? 'paid' : 'due',
            'advance' => $creation && $due <= 0.004 ? true : $i->advance, 'updated_at' => now(),
        ]);
    }

    /** Fund dey (wallet e jog hoy). Taka puro/aangshik/ekdom na pele due thake. */
    public static function give(int $resellerId, float $fund, float $discount, float $payNow, string $method, ?string $ref, string $date, ?string $remarks, string $by): int
    {
        $fund = round($fund, 2);
        $discount = round($discount, 2);
        $payNow = round($payNow, 2);

        if ($fund <= 0) {
            throw new \RuntimeException('Fund amount dao.');
        }
        if ($discount < 0 || $discount > $fund) {
            throw new \RuntimeException('Discount fund er beshi hote pare na.');
        }
        if ($payNow < 0 || $payNow > $fund - $discount + 0.001) {
            throw new \RuntimeException('Payment (৳ ' . number_format($payNow, 2) . ') payable (৳ ' . number_format($fund - $discount, 2) . ') er beshi hote pare na.');
        }

        $id = DB::transaction(function () use ($resellerId, $fund, $discount, $payNow, $method, $ref, $date, $remarks, $by) {
            $id = DB::table('reseller_fund_invoices')->insertGetId([
                'invoice_no' => 'TMP' . uniqid(), 'reseller_id' => $resellerId, 'funding_date' => $date, 'fund_amount' => $fund,
                'discount' => $discount, 'paid_amount' => 0, 'refunded' => 0, 'status' => 'due', 'advance' => false,
                'given_by' => $by, 'remarks' => $remarks, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $no = 'RF' . date('ymd', strtotime($date)) . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
            DB::table('reseller_fund_invoices')->where('id', $id)->update(['invoice_no' => $no]);

            $txn = Wallet::credit($resellerId, $fund, 'fund', $no, "Fund {$no}", $by);
            DB::table('reseller_fund_invoices')->where('id', $id)->update(['wallet_txn_id' => $txn->id]);

            if ($payNow > 0) {
                self::recordPayment($id, $payNow, $method, $ref, $date, $by, true);
            }
            return $id;
        });

        Cache::forget('dash_finance_cards');
        return $id;
    }

    public static function pay(int $id, float $amount, string $method, ?string $ref, string $date, string $by): void
    {
        DB::transaction(function () use ($id, $amount, $method, $ref, $date, $by) {
            $i = DB::table('reseller_fund_invoices')->where('id', $id)->lockForUpdate()->first();
            if (! $i) {
                throw new \RuntimeException('Fund invoice paoa jayni.');
            }
            $due = self::due($i);
            if ($amount <= 0 || $amount > $due + 0.001) {
                throw new \RuntimeException('Payment due (৳ ' . number_format($due, 2) . ') er moddhe hote hobe.');
            }
            self::recordPayment($id, round($amount, 2), $method, $ref, $date, $by);
        });
        Cache::forget('dash_finance_cards');
    }

    /** Taka ferot + wallet theke fund kome. Wallet e balance na thakle hobe na. */
    public static function refund(int $id, float $amount, string $method, ?string $note, string $by): void
    {
        DB::transaction(function () use ($id, $amount, $method, $note, $by) {
            $i = DB::table('reseller_fund_invoices')->where('id', $id)->lockForUpdate()->first();
            if (! $i) {
                throw new \RuntimeException('Fund invoice paoa jayni.');
            }
            $net = round((float) $i->paid_amount - (float) $i->refunded, 2);
            if ($amount <= 0 || $amount > $net + 0.001) {
                throw new \RuntimeException('Refund max ৳ ' . number_format($net, 2) . ' (net payment).');
            }

            Wallet::debit((int) $i->reseller_id, round($amount, 2), $method, null, "Refund {$i->invoice_no}" . ($note ? ' · ' . $note : ''), $by, false);

            DB::table('reseller_fund_payments')->insert([
                'invoice_id' => $id, 'type' => 'refund', 'amount' => round($amount, 2), 'method' => $method, 'reference' => null,
                'paid_date' => today()->toDateString(), 'received_by' => $by, 'note' => $note, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('reseller_fund_invoices')->where('id', $id)->update(['refunded' => round((float) $i->refunded + $amount, 2), 'updated_at' => now()]);
        });
        Cache::forget('dash_finance_cards');
    }

    /** Payment/refund thakle delete hoy na. Fund kharoch hoye gele (wallet e kom) o hoy na. */
    public static function delete(int $id, string $by): void
    {
        DB::transaction(function () use ($id, $by) {
            $i = DB::table('reseller_fund_invoices')->where('id', $id)->lockForUpdate()->first();
            if (! $i) {
                throw new \RuntimeException('Fund invoice paoa jayni.');
            }
            if (DB::table('reseller_fund_payments')->where('invoice_id', $id)->exists()) {
                throw new \RuntimeException('Payment/refund record ache, delete kora jabe na.');
            }

            Wallet::debit((int) $i->reseller_id, (float) $i->fund_amount, 'fund', 'DEL-' . $i->invoice_no, "Fund {$i->invoice_no} delete", $by, false);
            DB::table('reseller_fund_invoices')->where('id', $id)->delete();
        });
        Cache::forget('dash_finance_cards');
    }
}
