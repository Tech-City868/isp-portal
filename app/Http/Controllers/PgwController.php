<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PgwController extends Controller
{
    private function date($v): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? (string) $v : null;
    }

    private function payments(Request $request, bool $isClient)
    {
        $t = $isClient ? 'online_payments' : 'reseller_topups';
        $who = $isClient ? 'customers' : 'resellers';
        $fk = $isClient ? 'customer_id' : 'reseller_id';
        $status = in_array($request->query('status'), ['initiated', 'processing', 'completed', 'failed', 'cancelled', 'check'], true) ? $request->query('status') : null;
        $gateway = in_array($request->query('gateway'), ['bkash', 'nagad'], true) ? $request->query('gateway') : null;
        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));
        $s = trim((string) $request->query('q', ''));

        $base = fn () => DB::table("{$t} as o")->join("{$who} as c", 'c.id', '=', "o.{$fk}")
            ->when($status, fn ($x) => $x->where('o.status', $status))
            ->when($gateway, fn ($x) => $x->where('o.gateway', $gateway))
            ->when($from, fn ($x) => $x->whereDate('o.created_at', '>=', $from))
            ->when($to, fn ($x) => $x->whereDate('o.created_at', '<=', $to))
            ->when($s !== '', fn ($x) => $x->where(fn ($w) => $w->where('c.name', 'like', "%{$s}%")->orWhere('o.trx_id', 'like', "%{$s}%")));

        $q = $base();
        if ($isClient) {
            $q->leftJoin('invoices as inv', 'inv.id', '=', 'o.invoice_id')->select('o.*', 'c.name as who', 'inv.invoice_no');
        } else {
            $q->select('o.*', 'c.name as who', DB::raw('NULL as invoice_no'));
        }
        $rows = $q->orderByDesc('o.id')->paginate(30)->withQueryString();

        $tiles = [
            'done' => (float) $base()->where('o.status', 'completed')->sum('o.amount'),
            'count' => $base()->where('o.status', 'completed')->count(),
            'failed' => $base()->whereIn('o.status', ['failed', 'cancelled'])->count(),
            'check' => $base()->whereIn('o.status', ['check', 'processing', 'initiated'])->count(),
        ];

        return view('pgw.list', ['rows' => $rows, 'tiles' => $tiles, 'isClient' => $isClient]);
    }

    public function clientPayments(Request $request)
    {
        return $this->payments($request, true);
    }

    public function resellerPayments(Request $request)
    {
        return $this->payments($request, false);
    }

    public function settlement(Request $request)
    {
        $state = in_array($request->query('state'), ['unsettled', 'settled', 'all'], true) ? $request->query('state') : 'unsettled';
        $gateway = in_array($request->query('gateway'), ['bkash', 'nagad'], true) ? $request->query('gateway') : null;
        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));

        $apply = function ($qb) use ($state, $gateway, $from, $to) {
            return $qb->where('o.status', 'completed')
                ->when($state === 'unsettled', fn ($x) => $x->whereNull('o.settled_at'))
                ->when($state === 'settled', fn ($x) => $x->whereNotNull('o.settled_at'))
                ->when($gateway, fn ($x) => $x->where('o.gateway', $gateway))
                ->when($from, fn ($x) => $x->whereDate('o.updated_at', '>=', $from))
                ->when($to, fn ($x) => $x->whereDate('o.updated_at', '<=', $to));
        };
        $cols = 'o.id, o.gateway, o.trx_id, o.amount, o.updated_at as at, c.name as who, o.settled_at, o.settlement_ref, o.gateway_fee';

        $a = $apply(DB::table('online_payments as o')->join('customers as c', 'c.id', '=', 'o.customer_id'))->selectRaw("'c' as src, {$cols}");
        $b = $apply(DB::table('reseller_topups as o')->join('resellers as c', 'c.id', '=', 'o.reseller_id'))->selectRaw("'r' as src, {$cols}");
        $rows = DB::query()->fromSub($a->unionAll($b), 'x')->orderByDesc('at')->paginate(30)->withQueryString();

        $sum = fn ($t, $cond) => (float) DB::table($t)->where('status', 'completed')->whereRaw($cond)->sum('amount');
        $tiles = [
            'unsettled' => $sum('online_payments', 'settled_at IS NULL') + $sum('reseller_topups', 'settled_at IS NULL'),
            'settled' => $sum('online_payments', 'settled_at IS NOT NULL') + $sum('reseller_topups', 'settled_at IS NOT NULL'),
            'fees' => (float) DB::table('online_payments')->sum('gateway_fee') + (float) DB::table('reseller_topups')->sum('gateway_fee'),
        ];

        return view('pgw.settlement', compact('rows', 'tiles', 'state'));
    }

    public function settle(Request $request)
    {
        $d = $request->validate([
            'items' => ['required', 'array', 'min:1'], 'items.*' => ['string', 'max:20'],
            'do' => ['required', 'in:settle,undo'],
            'ref' => ['nullable', 'string', 'max:100'], 'date' => ['nullable', 'date', 'before_or_equal:today'], 'fee_percent' => ['nullable', 'numeric', 'min:0', 'max:10'],
        ]);

        $ids = ['c' => [], 'r' => []];
        foreach ($d['items'] as $it) {
            [$src, $id] = array_pad(explode(':', $it, 2), 2, null);
            if (isset($ids[$src]) && ctype_digit((string) $id)) {
                $ids[$src][] = (int) $id;
            }
        }
        $tables = ['c' => 'online_payments', 'r' => 'reseller_topups'];
        $n = 0;

        foreach ($tables as $src => $t) {
            if (! $ids[$src]) {
                continue;
            }
            if ($d['do'] === 'undo') {
                $n += DB::table($t)->whereIn('id', $ids[$src])->whereNotNull('settled_at')->update(['settled_at' => null, 'settlement_ref' => null, 'gateway_fee' => null]);
                continue;
            }
            $pct = (float) ($d['fee_percent'] ?? 0);
            foreach (DB::table($t)->whereIn('id', $ids[$src])->where('status', 'completed')->whereNull('settled_at')->get(['id', 'amount']) as $r) {
                DB::table($t)->where('id', $r->id)->update([
                    'settled_at' => ($d['date'] ?? today()->toDateString()) . ' 12:00:00',
                    'settlement_ref' => ($d['ref'] ?? '') !== '' ? $d['ref'] : null,
                    'gateway_fee' => round((float) $r->amount * $pct / 100, 2),
                ]);
                $n++;
            }
        }

        return back()->with('success', $d['do'] === 'settle' ? "{$n} ta transaction settled mark kora hoyeche." : "{$n} ta transaction er settlement undo hoyeche.");
    }
}
