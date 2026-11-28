<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Support\Carbon;

class InvoiceMaker
{
    public static function number(Customer $c, string $month): string
    {
        return 'INV-' . str_replace('-', '', $month) . '-' . str_pad((string) $c->id, 5, '0', STR_PAD_LEFT);
    }

    /** Ei mashe er invoice na thakle banay. Reseller/waiver/package nai hole null */
    public static function ensure(Customer $c, string $month, ?string $dueDate = null): ?Invoice
    {
        if ($c->reseller_id || $c->is_waiver || ! $c->package_id) {
            return null;
        }
        $c->loadMissing('package');
        if (! $c->package) {
            return null;
        }

        $dim = Carbon::createFromFormat('Y-m-d', $month . '-01')->daysInMonth;
        $day = min(max((int) ($c->billing_day ?: 10), 1), $dim);
        $due = $dueDate ?: Carbon::createFromFormat('Y-m-d', $month . '-01')->day($day)->toDateString();

        return Invoice::firstOrCreate(
            ['customer_id' => $c->id, 'billing_month' => $month],
            ['invoice_no' => self::number($c, $month), 'amount' => $c->monthly_bill ?? $c->package->price, 'due_date' => $due]
        );
    }

    /** Notun client: due date 10 tarikh, kintu 3 dinar moddhe hole ajker 7 din por */
    public static function forNewClient(Customer $c): ?Invoice
    {
        $month = now()->format('Y-m');
        $due = Carbon::createFromFormat('Y-m-d', $month . '-10');
        if ($due->lt(today()->addDays(3))) {
            $due = today()->addDays(7);
        }
        return self::ensure($c, $month, $due->toDateString());
    }
}
