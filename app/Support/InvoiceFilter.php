<?php

namespace App\Support;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class InvoiceFilter
{
    public static function month(Request $r): string
    {
        $m = (string) $r->query('month', now()->format('Y-m'));
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m) ? $m : now()->format('Y-m');
    }

    public static function query(Request $r): Builder
    {
        $q = Invoice::query()->where('billing_month', self::month($r));

        $pay = $r->query('payment_status') ?: $r->query('status');
        if (in_array($pay, ['paid', 'partial', 'unpaid'], true)) {
            $q->where('status', $pay);
        }

        // Client filter e "status" = client status; billing page e eta "client_status"
        $params = collect($r->query())->except(['status'])->all();
        if ($r->query('client_status')) {
            $params['status'] = $r->query('client_status');
        }
        $cr = Request::create('/', 'GET', $params);

        return $q->whereHas('customer', fn ($c) => ClientFilter::apply($c, $cr));
    }
}
