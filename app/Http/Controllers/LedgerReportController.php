<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersReports;
use App\Services\Accounting;
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class LedgerReportController extends Controller
{
    use RendersReports;

    private function tile(string $label, $value, string $color, string $icon): array
    {
        return compact('label', 'value', 'color', 'icon');
    }

    public function trialBalance(Request $request)
    {
        $date = $this->dateIn($request, 'date', today()->toDateString());
        [$rows, $dr, $cr] = Ledger::trialBalance($date);
        $ok = abs($dr - $cr) < 0.01;

        return $this->renderReport($request, [
            'pretitle' => 'Accounting', 'file' => 'trial-balance', 'title' => 'Trial balance',
            'filters' => [['name' => 'date', 'label' => 'As of date', 'type' => 'date', 'default' => $date]],
            'tiles' => [
                $this->tile('Total debit', '৳ ' . number_format($dr, 2), 'cyan', 'trending-up'),
                $this->tile('Total credit', '৳ ' . number_format($cr, 2), 'teal', 'trending-down'),
                $this->tile('Difference', '৳ ' . number_format($dr - $cr, 2), $ok ? 'purple' : 'red', 'calculator'),
            ],
            'sections' => [[
                'title' => 'As of ' . Carbon::parse($date)->format('d M Y'),
                'columns' => [['Code'], ['Account'], ['Type'], ['Debit', 'money'], ['Credit', 'money']],
                'rows' => $rows, 'total' => ['', 'Total', '', $dr, $cr],
            ]],
            'note' => $ok ? 'Debit ar Credit mile geche.' : 'Debit-Credit mile ni: data check dorkar. Parthokko ' . number_format($dr - $cr, 2),
        ]);
    }

    public function balanceSheet(Request $request)
    {
        $date = $this->dateIn($request, 'date', today()->toDateString());
        $bs = Ledger::balanceSheet($date);
        $clean = fn (array $rows) => array_values(array_filter($rows, fn ($r) => abs($r[2]) >= 0.005));
        $cols = [['Code'], ['Account'], ['Amount', 'money']];

        $eqRows = $clean($bs['equity']);
        $eqRows[] = ['', 'Retained earnings (accumulated profit / loss)', $bs['retained']];

        $totalLE = round($bs['total_liabilities'] + $bs['total_equity'], 2);
        $diff = round($bs['total_assets'] - $totalLE, 2);

        return $this->renderReport($request, [
            'pretitle' => 'Accounting', 'file' => 'balance-sheet', 'title' => 'Balance sheet',
            'filters' => [['name' => 'date', 'label' => 'As of date', 'type' => 'date', 'default' => $date]],
            'tiles' => [
                $this->tile('Total assets', '৳ ' . number_format($bs['total_assets'], 2), 'cyan', 'wallet'),
                $this->tile('Liabilities', '৳ ' . number_format($bs['total_liabilities'], 2), 'teal', 'alert'),
                $this->tile('Equity', '৳ ' . number_format($bs['total_equity'], 2), 'purple', 'chart'),
                $this->tile('Difference', '৳ ' . number_format($diff, 2), abs($diff) < 0.01 ? 'slate' : 'red', 'calculator'),
            ],
            'sections' => [
                ['title' => 'Assets', 'columns' => $cols, 'rows' => $clean($bs['assets']), 'total' => ['', 'Total assets', $bs['total_assets']]],
                ['title' => 'Liabilities', 'columns' => $cols, 'rows' => $clean($bs['liabilities']), 'total' => ['', 'Total liabilities', $bs['total_liabilities']]],
                ['title' => 'Equity', 'columns' => $cols, 'rows' => $eqRows, 'total' => ['', 'Total equity', $bs['total_equity']]],
                ['title' => 'Check', 'columns' => [['Item'], ['Amount', 'money']], 'rows' => [
                    ['Total assets', $bs['total_assets']], ['Total liabilities + equity', $totalLE], ['Difference (0 howa uchit)', $diff],
                ]],
            ],
            'note' => 'Reseller wallet: positive balance = prepaid (liability), negative = receivable (asset). Stock average cost e. Opening balance equity = hisab shuru korar age-r balance.',
        ]);
    }

    public function transactions(Request $request)
    {
        $map = Ledger::accountMap();
        $code = (string) $request->query('account', '');
        $code = isset($map[$code]) ? $code : '';

        $from = $this->dateIn($request, 'from', now()->startOfMonth()->toDateString());
        $to = $this->dateIn($request, 'to', today()->toDateString());
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        if (Carbon::parse($from)->diffInDays(Carbon::parse($to)) > 366) {
            $from = Carbon::parse($to)->subDays(366)->toDateString();
        }

        $opts = ['' => 'All accounts'];
        foreach ($map as $c => [$n, $t]) {
            $opts[$c] = "{$c} · {$n}";
        }
        $label = fn (?string $c) => $c ? $c . ' ' . ($map[$c][0] ?? '') : '-';

        if ($code !== '') {
            [$open, $lines] = Ledger::accountLines($code, $from, $to);
            $bal = $open;
            $sumDr = 0.0;
            $sumCr = 0.0;
            $rows = [[Carbon::parse($from)->format('d M Y'), 'Opening', 'Brought forward', '', '', $open]];
            foreach ($lines as $l) {
                $isDr = $l['dr'] === $code;
                $bal += $isDr ? $l['amt'] : -$l['amt'];
                $isDr ? $sumDr += $l['amt'] : $sumCr += $l['amt'];
                $rows[] = [Carbon::parse($l['date'])->format('d M Y'), $l['src'], $l['desc'] . ($l['ref'] ? ' · ' . $l['ref'] : ''),
                    $isDr ? $l['amt'] : '', $isDr ? '' : $l['amt'], $bal];
            }
            $sections = [[
                'title' => ($map[$code][0] ?? $code) . ' (' . $code . ')',
                'columns' => [['Date'], ['Source'], ['Description'], ['Debit', 'money'], ['Credit', 'money'], ['Balance', 'money']],
                'rows' => $rows, 'total' => ['', '', 'Total / closing', $sumDr, $sumCr, $bal],
            ]];
            $note = 'Balance: positive = debit, negative = credit.';
        } else {
            $rows = [];
            foreach (Ledger::lines($from, $to) as $l) {
                $rows[] = [Carbon::parse($l['date'])->format('d M Y'), $l['src'], $l['desc'] . ($l['ref'] ? ' · ' . $l['ref'] : ''), $label($l['dr']), $label($l['cr']), $l['amt']];
            }
            $sections = [[
                'title' => 'All entries',
                'columns' => [['Date'], ['Source'], ['Description'], ['Debit a/c'], ['Credit a/c'], ['Amount', 'money']],
                'rows' => $rows,
            ]];
            $note = 'Prothom 500 ta dekhano hoy. Puro list Excel (CSV) e. Kono account select korle opening/closing balance shoho dekhabe.';
        }

        return $this->renderReport($request, [
            'pretitle' => 'Accounting', 'file' => 'accounting-transactions', 'title' => 'Accounting transactions',
            'filters' => [
                ['name' => 'account', 'label' => 'Account', 'type' => 'select', 'options' => $opts],
                ['name' => 'from', 'label' => 'From', 'type' => 'date', 'default' => $from],
                ['name' => 'to', 'label' => 'To', 'type' => 'date', 'default' => $to],
            ],
            'sections' => $sections, 'note' => $note,
        ]);
    }

    public function comparePnl(Request $request)
    {
        $n = in_array((int) $request->query('months'), [3, 6, 12], true) ? (int) $request->query('months') : 6;
        $heads = [];
        $data = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $s = now()->startOfMonth()->subMonths($i);
            $e = $i === 0 ? today() : $s->copy()->endOfMonth();
            $heads[] = $s->format('M y');
            $data[] = Accounting::profitLoss($s->toDateString(), $e->toDateString());
        }

        $row = fn (string $label, callable $f) => array_merge([$label], array_map($f, $data), [array_sum(array_map($f, $data))]);
        $incLabels = collect($data)->flatMap(fn ($d) => array_keys($d['incomes']))->unique()->values()->all();
        $expLabels = collect($data)->flatMap(fn ($d) => array_keys($d['expenses']))->unique()->values()->all();

        $rows = [array_merge(['REVENUE'], array_fill(0, $n + 1, ''))];
        $rows[] = $row('Client bill collection', fn ($d) => $d['bills']);
        $rows[] = $row('Reseller billing (daily charge)', fn ($d) => $d['reseller']);
        foreach ($incLabels as $l) {
            $rows[] = $row($l, fn ($d) => $d['incomes'][$l] ?? 0);
        }
        $rows[] = $row('Total revenue', fn ($d) => $d['revenue']);
        $rows[] = array_merge(['EXPENSE'], array_fill(0, $n + 1, ''));
        foreach ($expLabels as $l) {
            $rows[] = $row($l, fn ($d) => $d['expenses'][$l] ?? 0);
        }
        $rows[] = $row('Total expense', fn ($d) => $d['expense']);
        $rows[] = $row('NET PROFIT / (LOSS)', fn ($d) => $d['profit']);

        $cols = [['Item']];
        foreach ($heads as $h) {
            $cols[] = [$h, 'money'];
        }
        $cols[] = ['Total', 'money'];

        return $this->renderReport($request, [
            'pretitle' => 'Accounting', 'file' => 'compare-profit-loss', 'title' => 'Compare profit loss',
            'filters' => [['name' => 'months', 'label' => 'Months', 'type' => 'select', 'options' => [3 => 'Last 3 months', 6 => 'Last 6 months', 12 => 'Last 12 months'], 'default' => $n]],
            'sections' => [['title' => 'Month wise profit & loss', 'columns' => $cols, 'rows' => $rows]],
            'note' => 'Cost of goods sold average cost e. Reseller billing = daily charge (fund na).',
        ]);
    }
}
