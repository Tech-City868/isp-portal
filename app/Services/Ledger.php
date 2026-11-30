<?php

namespace App\Services;

use App\Models\AccountCategory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Ledger
{
    public const EPOCH = '2000-01-01';

    /** Ei account gulo sub-ledger theke auto hoy, tai manual journal e dewa jay na */
    public const DERIVED = ['1001', '1002', '1003', '1004', '1005', '1006', '1110', '1200', '2001', '2100', '2200'];

    private const METHOD_NAMES = [
        'cash' => 'Cash in hand', 'bkash' => 'bKash balance', 'nagad' => 'Nagad balance',
        'rocket' => 'Rocket balance', 'card' => 'Card / POS balance', 'bank' => 'Bank balance',
    ];

    public static function methodCode(?string $m): string
    {
        $i = array_search($m, Accounting::METHODS, true);
        return '100' . (($i === false ? 0 : $i) + 1);
    }

    /** code => [name, type] */
    public static function accountMap(): array
    {
        $a = [];
        foreach (Accounting::METHODS as $i => $m) {
            $a['100' . ($i + 1)] = [self::METHOD_NAMES[$m], 'asset'];
        }
        $a += [
            '1110' => ['Reseller fund receivable', 'asset'],
            '1200' => ['Inventory (stock)', 'asset'],
            '2001' => ['Reseller wallet (net)', 'liability'],
            '2100' => ['Bandwidth provider payable', 'liability'],
            '2200' => ['Supplier payable', 'liability'],
            '3001' => ['Opening balance equity', 'equity'],
            '4001' => ['Client bill collection', 'revenue'],
            '4002' => ['Reseller billing (daily charge)', 'revenue'],
            '4003' => ['Bandwidth sale', 'revenue'],
            '4004' => ['Service sales', 'revenue'],
            '4005' => ['Product sales', 'revenue'],
            '4006' => ['Other income', 'revenue'],
            '5100' => ['Bandwidth purchase', 'expense'],
            '5200' => ['Cost of goods sold / stock used', 'expense'],
            '5300' => ['Reseller fund discount', 'expense'],
            '5900' => ['Reseller wallet adjustments', 'expense'],
            '6999' => ['Uncategorized expense', 'expense'],
        ];
        foreach (AccountCategory::where('type', 'expense')->get() as $c) {
            $a['6' . str_pad((string) $c->id, 3, '0', STR_PAD_LEFT)] = [$c->name, 'expense'];
        }
        foreach (DB::table('accounts')->get() as $x) {
            $a[$x->code] ??= [$x->name, $x->type];
        }
        ksort($a);
        return $a;
    }

    /**
     * Shob source theke double-entry line. Prottek line: date, dr (debit account), cr (credit account), amt.
     * Manual journal line e dr ba cr ekta null thake.
     */
    public static function lines(string $from, string $to): array
    {
        $L = [];
        $add = function (string $date, ?string $dr, ?string $cr, float $amt, string $src, string $desc, ?string $ref = null) use (&$L) {
            $amt = round($amt, 2);
            if ($amt == 0.0) {
                return;
            }
            if ($amt < 0 && $dr && $cr) {
                [$dr, $cr] = [$cr, $dr];
                $amt = -$amt;
            }
            $L[] = ['date' => $date, 'dr' => $dr, 'cr' => $cr, 'amt' => $amt, 'src' => $src, 'desc' => $desc, 'ref' => $ref];
        };
        $mc = fn ($m) => self::methodCode($m);
        $between = fn ($q, string $col) => $q->whereDate($col, '>=', $from)->whereDate($col, '<=', $to);

        // Opening balance
        if ($from <= self::EPOCH) {
            foreach (DB::table('account_openings')->get() as $o) {
                $add(self::EPOCH, $mc($o->method), '3001', (float) $o->amount, 'Opening', 'Opening balance');
            }
        }

        // Client bill payment (din ar method wise)
        $rows = $between(DB::table('payments')->where('status', 'completed'), 'paid_at')
            ->groupBy(DB::raw('DATE(paid_at)'), 'method')
            ->selectRaw('DATE(paid_at) as d, method, COUNT(*) as n, SUM(amount) as t')->get();
        foreach ($rows as $r) {
            $add($r->d, $mc($r->method), '4001', (float) $r->t, 'Bill payment', $r->n . ' payment(s) · ' . ucfirst($r->method));
        }

        // Reseller wallet
        $rows = $between(DB::table('reseller_transactions'), 'created_at')
            ->groupBy(DB::raw('DATE(created_at)'), 'type', 'method')
            ->selectRaw('DATE(created_at) as d, type, method, COUNT(*) as n, SUM(amount) as t')->get();
        foreach ($rows as $r) {
            $t = (float) $r->t;
            if ($r->method === 'daily' && $r->type === 'debit') {
                $add($r->d, '2001', '4002', $t, 'Reseller billing', 'Daily charge (' . $r->n . ')');
            } elseif ($r->method === 'fund') {
                $r->type === 'credit'
                    ? $add($r->d, '1110', '2001', $t, 'Reseller fund (given)', 'Fund invoice (' . $r->n . ')')
                    : $add($r->d, '2001', '1110', $t, 'Reseller fund reversal', 'Fund invoice delete');
            } elseif ($r->method === 'adjustment') {
                $r->type === 'credit'
                    ? $add($r->d, '5900', '2001', $t, 'Reseller adjustment', 'Wallet credit adjustment')
                    : $add($r->d, '2001', '5900', $t, 'Reseller adjustment', 'Wallet debit adjustment');
            } elseif ($r->type === 'credit') {
                $add($r->d, $mc($r->method), '2001', $t, 'Reseller fund', ucfirst($r->method) . ' (' . $r->n . ')');
            } else {
                $add($r->d, '2001', $mc($r->method), $t, 'Reseller refund', ucfirst($r->method) . ' (' . $r->n . ')');
            }
        }

        // Reseller fund payment ar discount
        $rows = $between(DB::table('reseller_fund_payments as x')->join('reseller_fund_invoices as i', 'i.id', '=', 'x.invoice_id')->join('resellers as r', 'r.id', '=', 'i.reseller_id')->where('x.type', 'payment'), 'x.paid_date')
            ->get(['x.paid_date as d', 'x.amount', 'x.method', 'x.reference', 'i.invoice_no', 'r.name']);
        foreach ($rows as $r) {
            $add($r->d, $mc($r->method), '1110', (float) $r->amount, 'Reseller fund payment', $r->name . ' · ' . $r->invoice_no, $r->reference);
        }
        $rows = $between(DB::table('reseller_fund_invoices as i')->join('resellers as r', 'r.id', '=', 'i.reseller_id')->where('i.discount', '>', 0), 'i.funding_date')
            ->get(['i.funding_date as d', 'i.discount', 'i.invoice_no', 'r.name']);
        foreach ($rows as $r) {
            $add($r->d, '5300', '1110', (float) $r->discount, 'Reseller fund discount', $r->name, $r->invoice_no);
        }

        // Income
        $rows = $between(DB::table('incomes as i')->leftJoin('account_categories as c', 'c.id', '=', 'i.category_id'), 'i.income_date')
            ->get(['i.income_date as d', 'i.amount', 'i.method', 'i.type', 'i.note', 'i.reference', 'c.name as cat']);
        foreach ($rows as $r) {
            $code = ['service' => '4004', 'product' => '4005'][$r->type] ?? '4006';
            $add($r->d, $mc($r->method), $code, (float) $r->amount, 'Income', trim(($r->cat ?: 'Income') . ($r->note ? ' · ' . $r->note : '')), $r->reference);
        }

        // Expense
        $rows = $between(DB::table('expenses as e')->leftJoin('account_categories as c', 'c.id', '=', 'e.category_id'), 'e.expense_date')
            ->get(['e.expense_date as d', 'e.amount', 'e.method', 'e.category_id', 'e.note', 'e.paid_to', 'e.reference', 'c.name as cat']);
        foreach ($rows as $r) {
            $code = $r->category_id ? '6' . str_pad((string) $r->category_id, 3, '0', STR_PAD_LEFT) : '6999';
            $add($r->d, $code, $mc($r->method), (float) $r->amount, 'Expense', trim(($r->cat ?: 'Expense') . ($r->paid_to ? ' · ' . $r->paid_to : '') . ($r->note ? ' · ' . $r->note : '')), $r->reference);
        }

        // Bandwidth buy
        $rows = $between(DB::table('bandwidth_bills as b')->join('bw_providers as p', 'p.id', '=', 'b.provider_id'), 'b.bill_date')
            ->get(['b.bill_date as d', 'b.amount', 'b.bill_no', 'p.name']);
        foreach ($rows as $r) {
            $add($r->d, '5100', '2100', (float) $r->amount, 'Bandwidth bill', $r->name, $r->bill_no);
        }
        $rows = $between(DB::table('bandwidth_payments as x')->join('bandwidth_bills as b', 'b.id', '=', 'x.bill_id')->join('bw_providers as p', 'p.id', '=', 'b.provider_id'), 'x.paid_date')
            ->get(['x.paid_date as d', 'x.amount', 'x.method', 'x.reference', 'p.name']);
        foreach ($rows as $r) {
            $add($r->d, '2100', $mc($r->method), (float) $r->amount, 'Bandwidth payment', $r->name, $r->reference);
        }

        // Bandwidth sale
        $rows = $between(DB::table('bandwidth_receipts as x')->join('bandwidth_sales as s', 's.id', '=', 'x.sale_id')->join('bw_clients as c', 'c.id', '=', 's.client_id'), 'x.received_date')
            ->get(['x.received_date as d', 'x.amount', 'x.method', 'x.reference', 'c.name']);
        foreach ($rows as $r) {
            $add($r->d, $mc($r->method), '4003', (float) $r->amount, 'Bandwidth receipt', $r->name, $r->reference);
        }

        // Purchase (stock)
        $rows = $between(DB::table('purchases as p')->join('suppliers as s', 's.id', '=', 'p.supplier_id'), 'p.purchase_date')
            ->get(['p.purchase_date as d', 'p.total', 'p.invoice_no', 's.name']);
        foreach ($rows as $r) {
            $add($r->d, '1200', '2200', (float) $r->total, 'Purchase', $r->name, $r->invoice_no);
        }
        $rows = $between(DB::table('purchase_payments as x')->join('purchases as p', 'p.id', '=', 'x.purchase_id')->join('suppliers as s', 's.id', '=', 'p.supplier_id'), 'x.paid_date')
            ->get(['x.paid_date as d', 'x.amount', 'x.method', 'x.reference', 's.name']);
        foreach ($rows as $r) {
            $add($r->d, '2200', $mc($r->method), (float) $r->amount, 'Purchase payment', $r->name, $r->reference);
        }

        // Cost of goods sold / stock used
        $avg = Inventory::avgMap();
        $rows = $between(DB::table('inv_sales as s')->join('inv_items as i', 'i.id', '=', 's.item_id'), 's.sale_date')
            ->get(['s.sale_date as d', 's.qty', 's.item_id', 'i.name']);
        foreach ($rows as $r) {
            $add($r->d, '5200', '1200', (float) $r->qty * ($avg[$r->item_id] ?? 0), 'Cost of goods sold', $r->name . ' × ' . (float) $r->qty);
        }
        $rows = $between(DB::table('inv_issues as s')->join('inv_items as i', 'i.id', '=', 's.item_id'), 's.issue_date')
            ->get(['s.issue_date as d', 's.qty', 's.item_id', 'i.name']);
        foreach ($rows as $r) {
            $add($r->d, '5200', '1200', (float) $r->qty * ($avg[$r->item_id] ?? 0), 'Stock used', $r->name . ' × ' . (float) $r->qty);
        }

        // Manual journal
        $rows = $between(DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.entry_id'), 'e.entry_date')
            ->get(['e.entry_date as d', 'e.narration', 'e.reference', 'l.account_code', 'l.debit', 'l.credit']);
        foreach ($rows as $r) {
            if ((float) $r->debit > 0) {
                $L[] = ['date' => $r->d, 'dr' => $r->account_code, 'cr' => null, 'amt' => round((float) $r->debit, 2), 'src' => 'Journal', 'desc' => $r->narration, 'ref' => $r->reference];
            }
            if ((float) $r->credit > 0) {
                $L[] = ['date' => $r->d, 'dr' => null, 'cr' => $r->account_code, 'amt' => round((float) $r->credit, 2), 'src' => 'Journal', 'desc' => $r->narration, 'ref' => $r->reference];
            }
        }

        usort($L, fn ($a, $b) => strcmp($a['date'], $b['date']) ?: strcmp($a['src'], $b['src']));

        return $L;
    }

    /** code => ['dr' => .., 'cr' => ..] (shuru theke $to porjonto) */
    public static function balances(string $to): array
    {
        $tot = [];
        foreach (self::lines(self::EPOCH, $to) as $l) {
            if ($l['dr']) {
                $tot[$l['dr']]['dr'] = ($tot[$l['dr']]['dr'] ?? 0) + $l['amt'];
            }
            if ($l['cr']) {
                $tot[$l['cr']]['cr'] = ($tot[$l['cr']]['cr'] ?? 0) + $l['amt'];
            }
        }
        return $tot;
    }

    /** @return array{0:array,1:float,2:float} [rows, total debit, total credit] */
    public static function trialBalance(string $to): array
    {
        $map = self::accountMap();
        $bal = self::balances($to);
        ksort($bal);
        $rows = [];
        $dr = 0.0;
        $cr = 0.0;

        foreach ($bal as $code => $t) {
            $net = round(($t['dr'] ?? 0) - ($t['cr'] ?? 0), 2);
            if (abs($net) < 0.005) {
                continue;
            }
            [$name, $type] = $map[$code] ?? ["Unknown ({$code})", 'asset'];
            $d = $net > 0 ? $net : 0.0;
            $c = $net < 0 ? -$net : 0.0;
            $rows[] = [$code, $name, ucfirst($type), $d, $c];
            $dr += $d;
            $cr += $c;
        }

        return [$rows, round($dr, 2), round($cr, 2)];
    }

    /** Reseller der wallet balance ($to porjonto) positive ar negative alada */
    public static function resellerSplit(string $to): array
    {
        $rows = DB::select(
            'SELECT t.balance_after AS b FROM reseller_transactions t WHERE t.id = (SELECT MAX(id) FROM reseller_transactions WHERE reseller_id = t.reseller_id AND created_at <= ?)',
            [$to . ' 23:59:59']
        );
        $pos = 0.0;
        $neg = 0.0;
        foreach ($rows as $r) {
            $b = (float) $r->b;
            $b >= 0 ? $pos += $b : $neg += -$b;
        }
        return [round($pos, 2), round($neg, 2)];
    }

    public static function balanceSheet(string $to): array
    {
        $map = self::accountMap();
        $assets = [];
        $liab = [];
        $eq = [];
        $rev = 0.0;
        $exp = 0.0;

        foreach (self::balances($to) as $code => $t) {
            $net = round(($t['dr'] ?? 0) - ($t['cr'] ?? 0), 2);
            [$name, $type] = $map[$code] ?? ["Unknown ({$code})", 'asset'];
            switch ($type) {
                case 'asset': $assets[$code] = [$code, $name, $net]; break;
                case 'liability': $liab[$code] = [$code, $name, -$net]; break;
                case 'equity': $eq[$code] = [$code, $name, -$net]; break;
                case 'revenue': $rev += -$net; break;
                case 'expense': $exp += $net; break;
            }
        }

        // Reseller wallet: positive = prepaid (liability), negative = receivable (asset)
        [$pos, $neg] = self::resellerSplit($to);
        if (isset($liab['2001']) || $pos > 0 || $neg > 0) {
            $liab['2001'] = ['2001', 'Reseller wallet (prepaid balance)', $pos];
            if ($neg > 0) {
                $assets['1100'] = ['1100', 'Reseller receivable (negative wallet)', $neg];
            }
        }

        ksort($assets);
        ksort($liab);
        ksort($eq);
        $retained = round($rev - $exp, 2);

        return [
            'assets' => array_values($assets), 'liabilities' => array_values($liab), 'equity' => array_values($eq), 'retained' => $retained,
            'total_assets' => round(array_sum(array_column($assets, 2)), 2),
            'total_liabilities' => round(array_sum(array_column($liab, 2)), 2),
            'total_equity' => round(array_sum(array_column($eq, 2)) + $retained, 2),
        ];
    }

    /** @return array{0:float,1:array} [opening (debit +), lines] */
    public static function accountLines(string $code, string $from, string $to): array
    {
        $open = 0.0;
        if ($from > self::EPOCH) {
            $prev = Carbon::parse($from)->subDay()->toDateString();
            foreach (self::lines(self::EPOCH, $prev) as $l) {
                if ($l['dr'] === $code) {
                    $open += $l['amt'];
                }
                if ($l['cr'] === $code) {
                    $open -= $l['amt'];
                }
            }
        }

        $rows = [];
        foreach (self::lines($from, $to) as $l) {
            if ($l['dr'] === $code || $l['cr'] === $code) {
                $rows[] = $l;
            }
        }

        return [round($open, 2), $rows];
    }

    /** Manual journal er revenue/expense, P&L er jonno: [revenue => [name => amt], expense => [name => amt]] */
    public static function manualPnl(string $from, string $to): array
    {
        $map = self::accountMap();
        $rows = DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.entry_id')
            ->whereBetween('e.entry_date', [$from, $to])->groupBy('l.account_code')
            ->selectRaw('l.account_code as code, SUM(l.debit) as dr, SUM(l.credit) as cr')->get();

        $rev = [];
        $exp = [];
        foreach ($rows as $r) {
            $a = $map[$r->code] ?? null;
            if (! $a) {
                continue;
            }
            if ($a[1] === 'revenue') {
                $rev[$a[0]] = ($rev[$a[0]] ?? 0) + ((float) $r->cr - (float) $r->dr);
            } elseif ($a[1] === 'expense') {
                $exp[$a[0]] = ($exp[$a[0]] ?? 0) + ((float) $r->dr - (float) $r->cr);
            }
        }

        return [$rev, $exp];
    }
}
