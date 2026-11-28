<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Reseller;
use App\Models\SmsLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ResellerBilling
{
    /** Je status e daily charge kate (Left/disconnected e kate na) */
    public const BILLABLE = ['active', 'suspended'];

    public static function rate(int $resellerId, ?int $packageId): ?float
    {
        if (! $packageId) {
            return null;
        }
        $v = DB::table('reseller_tariffs')->where('reseller_id', $resellerId)->where('package_id', $packageId)->value('monthly_rate');
        return $v === null ? null : (float) $v;
    }

    public static function daily(float $monthlyRate, Carbon $date): float
    {
        return round($monthlyRate / $date->daysInMonth, 2);
    }

    /** Ekdin er mot charge (blocked user shoho, karon unblock holei charge hobe) */
    public static function dailyTotal(int $resellerId, ?Carbon $date = null): float
    {
        $date = $date ?: now();
        $rates = DB::table('customers as c')
            ->join('reseller_tariffs as t', function ($j) {
                $j->on('t.package_id', '=', 'c.package_id')->on('t.reseller_id', '=', 'c.reseller_id');
            })
            ->where('c.reseller_id', $resellerId)
            ->whereIn('c.status', self::BILLABLE)
            ->pluck('t.monthly_rate');

        return round($rates->sum(fn ($r) => self::daily((float) $r, $date)), 2);
    }

    /**
     * Reseller er user der $date er charge kate. Ekbar charge hole abar katbe na.
     * @return array{0:int,1:float,2:array<int,string>} [users, amount, tariff nai emon user]
     */
    public static function chargeRows(int $resellerId, Carbon $date, ?int $onlyCustomerId = null): array
    {
        $date = $date->copy()->startOfDay();
        $day = $date->toDateString();
        $missing = [];
        $users = 0;
        $total = 0.0;

        DB::transaction(function () use ($resellerId, $date, $day, $onlyCustomerId, &$missing, &$users, &$total) {
            $reseller = Reseller::lockForUpdate()->findOrFail($resellerId);

            $charged = DB::table('reseller_charges')->where('charge_date', $day)->whereNotNull('customer_id')->select('customer_id');

            $customers = Customer::where('reseller_id', $reseller->id)
                ->whereIn('status', self::BILLABLE)
                ->where('reseller_blocked', false)
                ->whereRaw('COALESCE(connection_date, DATE(created_at)) <= ?', [$day])
                ->whereNotIn('id', $charged)
                ->when($onlyCustomerId, fn ($q) => $q->where('id', $onlyCustomerId))
                ->get();

            $now = now();
            $rows = [];
            foreach ($customers as $c) {
                $rate = self::rate($reseller->id, $c->package_id);
                if ($rate === null) {
                    $missing[] = $c->pppoe_username;
                    continue;
                }
                $amount = self::daily($rate, $date);
                $rows[] = [
                    'reseller_id' => $reseller->id,
                    'customer_id' => $c->id,
                    'package_id' => $c->package_id,
                    'charge_date' => $day,
                    'monthly_rate' => $rate,
                    'days_in_month' => $date->daysInMonth,
                    'amount' => $amount,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $total += $amount;
                $users++;
            }

            if ($rows) {
                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('reseller_charges')->insert($chunk);
                }
                if ($total > 0) {
                    Wallet::debit($reseller->id, $total, 'daily', null, "Daily charge {$day} · {$users} user", 'system', true);
                }
            }
        });

        if ($users > 0) {
            self::blockIfNegative($resellerId);
        }

        return [$users, round($total, 2), $missing];
    }

    public static function chargeCustomerToday(Customer $c): array
    {
        if (! $c->reseller_id) {
            return [0, 0.0, []];
        }
        return self::chargeRows($c->reseller_id, now(), $c->id);
    }

    public static function blockIfNegative(int $resellerId): int
    {
        $r = Reseller::find($resellerId);
        if (! $r || $r->balance > 0.004) {
            return 0;
        }

        $n = 0;
        Customer::where('reseller_id', $r->id)->where('status', 'active')->get()->each(function ($c) use (&$n) {
            $c->update(['status' => 'suspended', 'reseller_blocked' => true]);
            $n++;
        });

        if ($n > 0) {
            self::notifyOnce($r, 'wallet_block', sprintf(
                'Your balance is Tk %s. %d users are blocked. Please add fund to restore service. - %s',
                number_format($r->balance), $n, config('sms.company')
            ));
        }

        return $n;
    }

    /** Balance ek din er charge cover korle blocked user der abar chalu kore */
    public static function unblockIfPositive(int $resellerId): int
    {
        $r = Reseller::find($resellerId);
        if (! $r) {
            return 0;
        }

        $q = fn () => Customer::where('reseller_id', $r->id)->where('reseller_blocked', true);
        if ($q()->count() === 0) {
            return 0;
        }
        if ($r->balance <= 0 || $r->balance < self::dailyTotal($r->id)) {
            return 0;
        }

        $n = 0;
        $q()->get()->each(function ($c) use (&$n) {
            if ($c->expiry_date && $c->expiry_date->lt(today()) && ! ($c->extended_until && $c->extended_until->gte(today()))) {
                $c->update(['reseller_blocked' => false, 'suspend_reason' => 'expired']);
                return;
            }
            $c->update(['status' => 'active', 'reseller_blocked' => false]);
            $n++;
        });

        self::chargeRows($r->id, now());

        return $n;
    }

    public static function lowBalanceCheck(Reseller $r): void
    {
        $daily = self::dailyTotal($r->id);
        if ($daily <= 0 || $r->balance <= 0) {
            return;
        }
        $days = (int) floor($r->balance / $daily);
        if ($days < 3) {
            self::notifyOnce($r, 'wallet_low', sprintf(
                'Low balance: Tk %s covers about %d day(s). Please add fund. - %s',
                number_format($r->balance), $days, config('sms.company')
            ));
        }
    }

    private static function notifyOnce(Reseller $r, string $type, string $message): void
    {
        $phone = Sms::normalize($r->phone) ?? $r->phone;
        if (SmsLog::where('type', $type)->where('phone', $phone)->whereDate('created_at', today())->exists()) {
            return;
        }
        try {
            Sms::send($r->phone, $message, $type);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
