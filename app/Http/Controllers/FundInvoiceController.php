<?php

namespace App\Http\Controllers;

use App\Services\Accounting;
use App\Services\ResellerFunding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FundInvoiceController extends Controller
{
    private function date($v): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? (string) $v : null;
    }

    private function filtered(Request $r)
    {
        $q = DB::table('reseller_fund_invoices as i')->join('resellers as r', 'r.id', '=', 'i.reseller_id');

        if (ctype_digit((string) $r->query('reseller'))) {
            $q->where('i.reseller_id', (int) $r->query('reseller'));
        }

        $st = array_values(array_intersect((array) $r->query('status', []), ['fund', 'due', 'paid', 'discount', 'advance', 'received']));
        if ($st && ! in_array('fund', $st, true)) {
            $q->where(function ($w) use ($st) {
                foreach ($st as $s) {
                    match ($s) {
                        'due' => $w->orWhereRaw('i.fund_amount - i.discount - i.paid_amount > 0.004'),
                        'paid' => $w->orWhereRaw('i.fund_amount - i.discount - i.paid_amount <= 0.004'),
                        'discount' => $w->orWhere('i.discount', '>', 0),
                        'advance' => $w->orWhere('i.advance', true),
                        'received' => $w->orWhere('i.paid_amount', '>', 0),
                    };
                }
            });
        }

        if ($from = $this->date($r->query('from'))) {
            $q->where('i.funding_date', '>=', $from);
        }
        if ($to = $this->date($r->query('to'))) {
            $q->where('i.funding_date', '<=', $to);
        }

        $m = $r->query('method');
        if (in_array($m, Accounting::METHODS, true)) {
            $q->whereExists(fn ($x) => $x->select(DB::raw(1))->from('reseller_fund_payments as p')->whereColumn('p.invoice_id', 'i.id')->where('p.type', 'payment')->where('p.method', $m));
        }
        $by = trim((string) $r->query('received_by', ''));
        if ($by !== '') {
            $q->whereExists(fn ($x) => $x->select(DB::raw(1))->from('reseller_fund_payments as p')->whereColumn('p.invoice_id', 'i.id')->where('p.type', 'payment')->where('p.received_by', $by));
        }
        if (in_array($r->query('restrict'), ['blocked', 'unblocked'], true)) {
            $q->where('r.online_fund_blocked', $r->query('restrict') === 'blocked');
        }

        return $q;
    }

    private const SEL = "i.*, r.name as reseller, r.online_fund_blocked as blocked,
        (SELECT p.paid_date FROM reseller_fund_payments p WHERE p.invoice_id = i.id AND p.type = 'payment' ORDER BY p.id DESC LIMIT 1) as last_paid,
        (SELECT p.received_by FROM reseller_fund_payments p WHERE p.invoice_id = i.id AND p.type = 'payment' ORDER BY p.id DESC LIMIT 1) as last_by";

    public function index(Request $request)
    {
        if ($request->query('export') === 'csv') {
            return $this->csv($request);
        }

        $per = in_array((int) $request->query('per'), [25, 50, 100], true) ? (int) $request->query('per') : 25;
        $rows = $this->filtered($request)->selectRaw(self::SEL)->orderByDesc('i.id')->paginate($per)->withQueryString();
        $tot = $this->filtered($request)->selectRaw('COALESCE(SUM(i.fund_amount - i.refunded), 0) as f, COALESCE(SUM(i.paid_amount - i.refunded), 0) as p, COALESCE(SUM(i.discount), 0) as d, COALESCE(SUM(i.fund_amount - i.discount - i.paid_amount), 0) as due')->first();

        return view('fund_invoices.index', [
            'rows' => $rows, 'tot' => $tot,
            'resellers' => DB::table('resellers')->orderBy('name')->get(['id', 'name', 'online_fund_blocked']),
            'receivers' => DB::table('reseller_fund_payments')->whereNotNull('received_by')->distinct()->orderBy('received_by')->pluck('received_by'),
        ]);
    }

    private function csv(Request $request)
    {
        $rows = $this->filtered($request)->selectRaw(self::SEL)->orderByDesc('i.id')->limit(5000)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Reseller', 'Invoice', 'Fund', 'Payment', 'Discount', 'Due', 'Funding date', 'Given by', 'Last received', 'Received by', 'Remarks', 'Online restrict']);
            $cell = fn ($v) => (is_string($v) && preg_match('/^[=+\-@\t\r]/', $v)) ? "'" . $v : $v;
            foreach ($rows as $r) {
                fputcsv($out, array_map($cell, [
                    $r->reseller, $r->invoice_no, $r->fund_amount - $r->refunded, $r->paid_amount - $r->refunded, $r->discount, ResellerFunding::due($r),
                    $r->funding_date, $r->given_by, $r->last_paid, $r->last_by, $r->remarks, $r->blocked ? 'Blocked' : 'Unblocked',
                ]));
            }
            fclose($out);
        }, 'reseller-funding-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'reseller_id' => ['required', 'exists:resellers,id'],
            'fund_amount' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'pay_now' => ['nullable', 'numeric', 'min:0'],
            'method' => ['required', Rule::in(Accounting::METHODS)],
            'reference' => ['nullable', 'string', 'max:100'],
            'funding_date' => ['required', 'date', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            ResellerFunding::give((int) $d['reseller_id'], (float) $d['fund_amount'], (float) ($d['discount'] ?? 0), (float) ($d['pay_now'] ?? 0),
                $d['method'], ($d['reference'] ?? '') !== '' ? $d['reference'] : null, $d['funding_date'], ($d['remarks'] ?? '') !== '' ? $d['remarks'] : null, auth()->user()->name);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['fund' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Fund dewa hoyeche, reseller er wallet e jog hoyeche.');
    }

    public function show(int $id)
    {
        $i = DB::table('reseller_fund_invoices as i')->join('resellers as r', 'r.id', '=', 'i.reseller_id')->where('i.id', $id)->first(['i.*', 'r.name as reseller', 'r.balance']);
        abort_unless($i, 404);
        $payments = DB::table('reseller_fund_payments')->where('invoice_id', $id)->orderBy('id')->get();

        return view('fund_invoices.show', compact('i', 'payments'));
    }

    public function pay(Request $request, int $id)
    {
        $d = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'], 'method' => ['required', Rule::in(Accounting::METHODS)],
            'paid_date' => ['required', 'date', 'before_or_equal:today'], 'reference' => ['nullable', 'string', 'max:100'],
        ]);
        try {
            ResellerFunding::pay($id, (float) $d['amount'], $d['method'], ($d['reference'] ?? '') !== '' ? $d['reference'] : null, $d['paid_date'], auth()->user()->name);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Payment receive hoyeche.');
    }

    public function refund(Request $request, int $id)
    {
        $d = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'], 'method' => ['required', Rule::in(Accounting::METHODS)], 'note' => ['nullable', 'string', 'max:200'],
        ]);
        try {
            ResellerFunding::refund($id, (float) $d['amount'], $d['method'], ($d['note'] ?? '') !== '' ? $d['note'] : null, auth()->user()->name);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Refund hoyeche (wallet theke fund kome geche).');
    }

    public function destroy(int $id)
    {
        try {
            ResellerFunding::delete($id, auth()->user()->name);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return redirect()->route('fund-invoices.index')->with('success', 'Fund delete hoyeche, wallet theke fund soriye newa hoyeche.');
    }

    public function restrict(int $reseller)
    {
        $cur = (bool) DB::table('resellers')->where('id', $reseller)->value('online_fund_blocked');
        DB::table('resellers')->where('id', $reseller)->update(['online_fund_blocked' => ! $cur]);
        return back()->with('success', $cur ? 'Online fund recharge Unblocked.' : 'Online fund recharge Blocked.');
    }

    public function restrictBulk(Request $request)
    {
        $d = $request->validate(['ids' => ['required', 'string', 'max:5000'], 'do' => ['required', 'in:block,unblock']]);
        $ids = array_filter(array_map('intval', explode(',', $d['ids'])));
        $resellers = DB::table('reseller_fund_invoices')->whereIn('id', $ids)->distinct()->pluck('reseller_id');
        DB::table('resellers')->whereIn('id', $resellers)->update(['online_fund_blocked' => $d['do'] === 'block']);

        return back()->with('success', $resellers->count() . ' ta reseller er online fund recharge ' . ($d['do'] === 'block' ? 'Blocked' : 'Unblocked') . '.');
    }
}
