<?php

namespace App\Http\Controllers;

use App\Services\Accounting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AccountingController extends Controller
{
    private function d($v, string $default): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? (string) $v : $default;
    }

    public function dashboard()
    {
        $ms = now()->startOfMonth()->toDateString();
        $today = today()->toDateString();

        $pl = Accounting::profitLoss($ms, $today);
        [$revSeries, $expSeries] = Accounting::monthlySeries(6);
        $expCats = collect($pl['expenses'])->map(fn ($v, $k) => ['label' => (string) $k, 'value' => (float) $v])->values()->take(8)->all();

        $balances = [];
        foreach (Accounting::METHODS as $m) {
            $balances[$m] = Accounting::balanceAt($m);
        }

        return view('accounts.dashboard', [
            'pl' => $pl, 'revSeries' => $revSeries, 'expSeries' => $expSeries, 'expCats' => $expCats,
            'balances' => $balances, 'total' => array_sum($balances),
        ]);
    }

    public function dailyAccount(Request $request)
    {
        $date = $this->d($request->query('date'), today()->toDateString());
        $prev = Carbon::parse($date)->subDay()->toDateString();

        $rows = [];
        $tot = ['open' => 0.0, 'in' => 0.0, 'out' => 0.0, 'close' => 0.0];
        foreach (Accounting::METHODS as $m) {
            $open = Accounting::balanceAt($m, $prev);
            $in = Accounting::in($m, $date, $date);
            $out = Accounting::out($m, $date, $date);
            $rows[$m] = ['open' => $open, 'in' => $in, 'out' => $out, 'close' => $open + $in - $out];
            foreach (['open', 'in', 'out', 'close'] as $k) {
                $tot[$k] += $rows[$m][$k];
            }
        }

        $moves = Accounting::movements(null, $date, $date);

        return view('accounts.daily_account', compact('date', 'rows', 'tot', 'moves'));
    }

    public function cashBook(Request $request)
    {
        $method = $request->query('method', 'cash');
        $method = in_array($method, Accounting::METHODS, true) ? $method : null;

        $from = $this->d($request->query('from'), now()->startOfMonth()->toDateString());
        $to = $this->d($request->query('to'), today()->toDateString());
        if (Carbon::parse($from)->diffInDays(Carbon::parse($to), false) > 366) {
            $from = Carbon::parse($to)->subDays(366)->toDateString();
        }
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $opening = Accounting::balanceAt($method, Carbon::parse($from)->subDay()->toDateString());
        $moves = Accounting::movements($method, $from, $to);

        $bal = $opening;
        $totIn = 0.0;
        $totOut = 0.0;
        foreach ($moves as &$r) {
            $bal += $r['in'] - $r['out'];
            $r['bal'] = $bal;
            $totIn += $r['in'];
            $totOut += $r['out'];
        }
        unset($r);

        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($moves, $opening) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Date', 'Source', 'Description', 'Method', 'Reference', 'In', 'Out', 'Balance']);
                fputcsv($out, ['', 'Opening', '', '', '', '', '', $opening]);
                $cell = fn ($v) => (is_string($v) && preg_match('/^[=+\-@\t\r]/', $v)) ? "'" . $v : $v;
                foreach ($moves as $r) {
                    fputcsv($out, array_map($cell, [$r['at']->format('Y-m-d H:i'), $r['src'], $r['desc'], $r['method'], $r['ref'], $r['in'], $r['out'], $r['bal']]));
                }
                fclose($out);
            }, "cash-book-{$from}-to-{$to}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('accounts.cash_book', [
            'method' => $method, 'from' => $from, 'to' => $to, 'opening' => $opening, 'moves' => $moves,
            'totIn' => $totIn, 'totOut' => $totOut, 'closing' => $bal,
        ]);
    }

    public function balances()
    {
        $rows = [];
        $tot = ['open' => 0.0, 'in' => 0.0, 'out' => 0.0, 'bal' => 0.0];
        foreach (Accounting::METHODS as $m) {
            $open = Accounting::opening($m);
            $in = Accounting::in($m);
            $out = Accounting::out($m);
            $rows[$m] = ['open' => $open, 'in' => $in, 'out' => $out, 'bal' => $open + $in - $out];
            $tot['open'] += $open; $tot['in'] += $in; $tot['out'] += $out; $tot['bal'] += $rows[$m]['bal'];
        }
        return view('accounts.balances', compact('rows', 'tot'));
    }

    public function openings(Request $request)
    {
        $request->validate(['openings' => ['array'], 'openings.*' => ['nullable', 'numeric', 'min:-100000000', 'max:100000000']]);

        foreach (Accounting::METHODS as $m) {
            $v = $request->input("openings.$m");
            DB::table('account_openings')->updateOrInsert(
                ['method' => $m],
                ['amount' => ($v === null || $v === '') ? 0 : round((float) $v, 2), 'updated_at' => now(), 'created_at' => now()]
            );
        }
        Cache::forget('dash_finance_cards');

        return back()->with('success', 'Opening balance save hoyeche.');
    }

    public function profitLoss(Request $request)
    {
        $from = $this->d($request->query('from'), now()->startOfMonth()->toDateString());
        $to = $this->d($request->query('to'), today()->toDateString());
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $days = Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1;
        $prevTo = Carbon::parse($from)->subDay();
        $prevFrom = $prevTo->copy()->subDays($days - 1);

        $cur = Accounting::profitLoss($from, $to);
        $prev = Accounting::profitLoss($prevFrom->toDateString(), $prevTo->toDateString());

        $merge = fn ($a, $b) => collect(array_keys($a))->merge(array_keys($b))->unique()->values()
            ->map(fn ($k) => ['label' => $k, 'cur' => $a[$k] ?? 0.0, 'prev' => $b[$k] ?? 0.0])->all();

        return view('accounts.profit_loss', [
            'from' => $from, 'to' => $to, 'prevFrom' => $prevFrom->toDateString(), 'prevTo' => $prevTo->toDateString(),
            'cur' => $cur, 'prev' => $prev,
            'incomeRows' => $merge($cur['incomes'], $prev['incomes']),
            'expenseRows' => $merge($cur['expenses'], $prev['expenses']),
        ]);
    }
}
