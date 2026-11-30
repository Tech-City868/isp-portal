<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Accounting
{
    public const METHODS = ['cash', 'bkash', 'nagad', 'rocket', 'card', 'bank'];

    public static function opening(?string $method): float
    {
        $q = DB::table('account_openings');
        if ($method) {
            $q->where('method', $method);
        }
        return (float) $q->sum('amount');
    }

    private static function range($q, string $col, ?string $from, ?string $to, bool $datetime)
    {
        if ($from) {
            $datetime ? $q->whereDate($col, '>=', $from) : $q->where($col, '>=', $from);
        }
        if ($to) {
            $datetime ? $q->whereDate($col, '<=', $to) : $q->where($col, '<=', $to);
        }
        return $q;
    }

    /** Je taka company te ashe: bill payment + reseller fund (real) + income + bandwidth sale receipt */
    public static function in(?string $method, ?string $from = null, ?string $to = null): float
    {
        $p = DB::table('payments')->where('status', 'completed');
        $r = DB::table('reseller_transactions')->where('type', 'credit')->whereNotIn('method', ['adjustment', 'daily', 'fund']);
        $i = DB::table('incomes');
        $b = DB::table('bandwidth_receipts');
        $fp = DB::table('reseller_fund_payments')->where('type', 'payment');

        if ($method) {
            foreach ([$p, $r, $i, $b, $fp] as $q) {
                $q->where('method', $method);
            }
        }

        self::range($p, 'paid_at', $from, $to, true);
        self::range($r, 'created_at', $from, $to, true);
        self::range($i, 'income_date', $from, $to, false);
        self::range($b, 'received_date', $from, $to, false);
        self::range($fp, 'paid_date', $from, $to, false);

        return (float) $p->sum('amount') + (float) $r->sum('amount') + (float) $i->sum('amount') + (float) $b->sum('amount') + (float) $fp->sum('amount');
    }

    /** Je taka jay: expense + bandwidth payment + purchase payment + reseller refund */
    public static function out(?string $method, ?string $from = null, ?string $to = null): float
    {
        $e = DB::table('expenses');
        $bp = DB::table('bandwidth_payments');
        $pp = DB::table('purchase_payments');
        $rf = DB::table('reseller_transactions')->where('type', 'debit')->whereNotIn('method', ['adjustment', 'daily', 'fund']);

        if ($method) {
            foreach ([$e, $bp, $pp, $rf] as $q) {
                $q->where('method', $method);
            }
        }

        self::range($e, 'expense_date', $from, $to, false);
        self::range($bp, 'paid_date', $from, $to, false);
        self::range($pp, 'paid_date', $from, $to, false);
        self::range($rf, 'created_at', $from, $to, true);

        return (float) $e->sum('amount') + (float) $bp->sum('amount') + (float) $pp->sum('amount') + (float) $rf->sum('amount');
    }

    public static function balanceAt(?string $method, ?string $to = null): float
    {
        return self::opening($method) + self::in($method, null, $to) - self::out($method, null, $to);
    }

    /** @return array<int,array<string,mixed>> */
    public static function movements(?string $method, string $from, string $to): array
    {
        $rows = [];
        $dated = fn ($d, int $h, int $m) => Carbon::parse($d)->setTime($h, $m);

        $pay = DB::table('payments as p')
            ->join('customers as c', 'c.id', '=', 'p.customer_id')
            ->leftJoin('invoices as i', 'i.id', '=', 'p.invoice_id')
            ->where('p.status', 'completed')->whereDate('p.paid_at', '>=', $from)->whereDate('p.paid_at', '<=', $to)
            ->when($method, fn ($q) => $q->where('p.method', $method))
            ->select('p.paid_at as at', 'p.amount', 'p.method', 'p.trx_id as ref', 'c.name as who', 'i.invoice_no')->get();
        foreach ($pay as $x) {
            $rows[] = ['at' => Carbon::parse($x->at), 'src' => 'Bill payment', 'desc' => trim(($x->invoice_no ?: '') . ' · ' . $x->who, ' ·'),
                'method' => $x->method, 'ref' => $x->ref, 'in' => (float) $x->amount, 'out' => 0.0];
        }

        $res = DB::table('reseller_transactions as t')
            ->join('resellers as r', 'r.id', '=', 't.reseller_id')
            ->whereNotIn('t.method', ['adjustment', 'daily', 'fund'])
            ->whereDate('t.created_at', '>=', $from)->whereDate('t.created_at', '<=', $to)
            ->when($method, fn ($q) => $q->where('t.method', $method))
            ->select('t.created_at as at', 't.amount', 't.method', 't.reference as ref', 't.type', 'r.name as who')->get();
        foreach ($res as $x) {
            $in = $x->type === 'credit';
            $rows[] = ['at' => Carbon::parse($x->at), 'src' => $in ? 'Reseller fund' : 'Reseller refund', 'desc' => $x->who,
                'method' => $x->method, 'ref' => $x->ref, 'in' => $in ? (float) $x->amount : 0.0, 'out' => $in ? 0.0 : (float) $x->amount];
        }

        $inc = DB::table('incomes as i')->leftJoin('account_categories as c', 'c.id', '=', 'i.category_id')
            ->where('i.income_date', '>=', $from)->where('i.income_date', '<=', $to)
            ->when($method, fn ($q) => $q->where('i.method', $method))
            ->select('i.income_date as at', 'i.amount', 'i.method', 'i.reference as ref', 'i.note', 'c.name as cat')->get();
        foreach ($inc as $x) {
            $rows[] = ['at' => $dated($x->at, 23, 0), 'src' => 'Income', 'desc' => trim(($x->cat ?: 'Income') . ($x->note ? ' · ' . $x->note : '')),
                'method' => $x->method, 'ref' => $x->ref, 'in' => (float) $x->amount, 'out' => 0.0];
        }

        $br = DB::table('bandwidth_receipts as x')->join('bandwidth_sales as s', 's.id', '=', 'x.sale_id')->join('bw_clients as c', 'c.id', '=', 's.client_id')
            ->where('x.received_date', '>=', $from)->where('x.received_date', '<=', $to)
            ->when($method, fn ($q) => $q->where('x.method', $method))
            ->select('x.received_date as at', 'x.amount', 'x.method', 'x.reference as ref', 'c.name as who')->get();
        foreach ($br as $x) {
            $rows[] = ['at' => $dated($x->at, 23, 5), 'src' => 'Bandwidth sale', 'desc' => $x->who,
                'method' => $x->method, 'ref' => $x->ref, 'in' => (float) $x->amount, 'out' => 0.0];
        }

        $exp = DB::table('expenses as e')->leftJoin('account_categories as c', 'c.id', '=', 'e.category_id')
            ->where('e.expense_date', '>=', $from)->where('e.expense_date', '<=', $to)
            ->when($method, fn ($q) => $q->where('e.method', $method))
            ->select('e.expense_date as at', 'e.amount', 'e.method', 'e.reference as ref', 'e.note', 'e.paid_to', 'c.name as cat')->get();
        foreach ($exp as $x) {
            $rows[] = ['at' => $dated($x->at, 23, 30), 'src' => 'Expense',
                'desc' => trim(($x->cat ?: 'Expense') . ($x->paid_to ? ' · ' . $x->paid_to : '') . ($x->note ? ' · ' . $x->note : '')),
                'method' => $x->method, 'ref' => $x->ref, 'in' => 0.0, 'out' => (float) $x->amount];
        }

        $bp = DB::table('bandwidth_payments as x')->join('bandwidth_bills as b', 'b.id', '=', 'x.bill_id')->join('bw_providers as p', 'p.id', '=', 'b.provider_id')
            ->where('x.paid_date', '>=', $from)->where('x.paid_date', '<=', $to)
            ->when($method, fn ($q) => $q->where('x.method', $method))
            ->select('x.paid_date as at', 'x.amount', 'x.method', 'x.reference as ref', 'p.name as who')->get();
        foreach ($bp as $x) {
            $rows[] = ['at' => $dated($x->at, 23, 35), 'src' => 'Bandwidth payment', 'desc' => $x->who,
                'method' => $x->method, 'ref' => $x->ref, 'in' => 0.0, 'out' => (float) $x->amount];
        }

        $pp = DB::table('purchase_payments as x')->join('purchases as p', 'p.id', '=', 'x.purchase_id')->join('suppliers as s', 's.id', '=', 'p.supplier_id')
            ->where('x.paid_date', '>=', $from)->where('x.paid_date', '<=', $to)
            ->when($method, fn ($q) => $q->where('x.method', $method))
            ->select('x.paid_date as at', 'x.amount', 'x.method', 'x.reference as ref', 's.name as who')->get();
        foreach ($pp as $x) {
            $rows[] = ['at' => $dated($x->at, 23, 40), 'src' => 'Purchase payment', 'desc' => $x->who,
                'method' => $x->method, 'ref' => $x->ref, 'in' => 0.0, 'out' => (float) $x->amount];
        }

        $fpay = DB::table('reseller_fund_payments as x')->join('reseller_fund_invoices as i', 'i.id', '=', 'x.invoice_id')->join('resellers as r', 'r.id', '=', 'i.reseller_id')
            ->where('x.type', 'payment')->where('x.paid_date', '>=', $from)->where('x.paid_date', '<=', $to)
            ->when($method, fn ($q) => $q->where('x.method', $method))
            ->select('x.paid_date as at', 'x.amount', 'x.method', 'x.reference as ref', 'r.name as who', 'i.invoice_no')->get();
        foreach ($fpay as $x) {
            $rows[] = ['at' => $dated($x->at, 23, 10), 'src' => 'Reseller fund payment', 'desc' => trim($x->who . ' · ' . $x->invoice_no, ' ·'),
                'method' => $x->method, 'ref' => $x->ref, 'in' => (float) $x->amount, 'out' => 0.0];
        }

        usort($rows, fn ($a, $b) => ($a['at']->timestamp <=> $b['at']->timestamp) ?: strcmp($a['src'], $b['src']));

        return $rows;
    }

    /** Accrual-style P&L: bill + reseller billing + bandwidth sale + income - (expense + bandwidth purchase + COGS + adjustment) */
    public static function profitLoss(string $from, string $to): array
    {
        $bills = (float) DB::table('payments')->where('status', 'completed')
            ->whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to)->sum('amount');
        $reseller = (float) DB::table('reseller_transactions')->where('type', 'debit')->where('method', 'daily')
            ->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)->sum('amount');

        $incomes = DB::table('incomes as i')->leftJoin('account_categories as c', 'c.id', '=', 'i.category_id')
            ->where('i.income_date', '>=', $from)->where('i.income_date', '<=', $to)
            ->groupBy('c.id', 'c.name')->selectRaw("COALESCE(c.name, 'Uncategorized') as name, SUM(i.amount) as total")
            ->orderByDesc('total')->get()->pluck('total', 'name')->map(fn ($v) => (float) $v)->all();

        $expenses = DB::table('expenses as e')->leftJoin('account_categories as c', 'c.id', '=', 'e.category_id')
            ->where('e.expense_date', '>=', $from)->where('e.expense_date', '<=', $to)
            ->groupBy('c.id', 'c.name')->selectRaw("COALESCE(c.name, 'Uncategorized') as name, SUM(e.amount) as total")
            ->orderByDesc('total')->get()->pluck('total', 'name')->map(fn ($v) => (float) $v)->all();

        $bwSale = (float) DB::table('bandwidth_receipts')->whereBetween('received_date', [$from, $to])->sum('amount');
        if ($bwSale > 0) {
            $incomes['Bandwidth sale'] = ($incomes['Bandwidth sale'] ?? 0) + $bwSale;
        }

        $bwCost = (float) DB::table('bandwidth_bills')->whereBetween('bill_date', [$from, $to])->sum('amount');
        if ($bwCost > 0) {
            $expenses['Bandwidth purchase'] = ($expenses['Bandwidth purchase'] ?? 0) + $bwCost;
        }

        $cogs = Inventory::cogs($from, $to);
        if ($cogs > 0) {
            $expenses['Cost of goods sold / stock used'] = ($expenses['Cost of goods sold / stock used'] ?? 0) + $cogs;
        }

        $fd = (float) DB::table('reseller_fund_invoices')->whereBetween('funding_date', [$from, $to])->sum('discount');
        if ($fd > 0) {
            $expenses['Reseller fund discount'] = ($expenses['Reseller fund discount'] ?? 0) + $fd;
        }

        $adj = DB::table('reseller_transactions')->where('method', 'adjustment')
            ->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'credit' THEN amount ELSE -amount END), 0) as a")->value('a');
        if (abs((float) $adj) > 0.004) {
            $expenses['Reseller wallet adjustments'] = (float) $adj;
        }

        [$mRev, $mExp] = Ledger::manualPnl($from, $to);
        foreach ($mRev as $k => $v) {
            $incomes[$k] = ($incomes[$k] ?? 0) + $v;
        }
        foreach ($mExp as $k => $v) {
            $expenses[$k] = ($expenses[$k] ?? 0) + $v;
        }

        $revenue = $bills + $reseller + array_sum($incomes);
        $expense = array_sum($expenses);

        return ['bills' => $bills, 'reseller' => $reseller, 'incomes' => $incomes, 'expenses' => $expenses,
            'revenue' => $revenue, 'expense' => $expense, 'profit' => $revenue - $expense];
    }

    /** Last $n mash er revenue ar expense (chart er jonno) */
    public static function monthlySeries(int $n = 6): array
    {
        $start = now()->startOfMonth()->subMonths($n - 1);
        $s = $start->toDateString();

        $group = fn ($table, $col, $amount = 'amount', $where = []) => DB::table($table)->where($where)
            ->where($col, '>=', $s)->selectRaw("DATE_FORMAT({$col}, '%Y-%m') as m, SUM({$amount}) as total")->groupBy('m')->pluck('total', 'm');

        $pay = $group('payments', 'paid_at', 'amount', ['status' => 'completed']);
        $chg = $group('reseller_transactions', 'created_at', 'amount', ['type' => 'debit', 'method' => 'daily']);
        $inc = $group('incomes', 'income_date');
        $bwr = $group('bandwidth_receipts', 'received_date');
        $exp = $group('expenses', 'expense_date');
        $bwb = $group('bandwidth_bills', 'bill_date');

        $rev = [];
        $out = [];
        for ($i = 0; $i < $n; $i++) {
            $d = $start->copy()->addMonths($i);
            $k = $d->format('Y-m');
            $rev[] = ['label' => $d->format('M'), 'value' => (float) ($pay[$k] ?? 0) + (float) ($chg[$k] ?? 0) + (float) ($inc[$k] ?? 0) + (float) ($bwr[$k] ?? 0)];
            $out[] = ['label' => $d->format('M'), 'value' => (float) ($exp[$k] ?? 0) + (float) ($bwb[$k] ?? 0)];
        }

        return [$rev, $out];
    }
}
