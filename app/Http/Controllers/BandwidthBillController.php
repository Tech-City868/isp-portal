<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AppliesPayments;
use App\Http\Controllers\Concerns\ParsesDates;
use App\Services\Accounting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BandwidthBillController extends Controller
{
    use AppliesPayments, ParsesDates;

    public function index(Request $request)
    {
        $from = $this->d($request->query('from'), now()->startOfMonth()->toDateString());
        $to = $this->d($request->query('to'), today()->toDateString());
        $provider = ctype_digit((string) $request->query('provider')) ? (int) $request->query('provider') : null;
        $status = in_array($request->query('status'), ['unpaid', 'partial', 'paid'], true) ? $request->query('status') : null;

        $base = fn () => DB::table('bandwidth_bills as b')->join('bw_providers as p', 'p.id', '=', 'b.provider_id')
            ->whereBetween('b.bill_date', [$from, $to])
            ->when($provider, fn ($q) => $q->where('b.provider_id', $provider))
            ->when($status, fn ($q) => $q->where('b.status', $status));

        $bills = $base()->leftJoin('bw_items as i', 'i.id', '=', 'b.item_id')
            ->select('b.*', 'p.name as provider', 'i.name as item')->orderByDesc('b.bill_date')->orderByDesc('b.id')
            ->paginate(25)->withQueryString();

        $tiles = [
            'billed' => (float) $base()->sum('b.amount'),
            'paid' => (float) DB::table('bandwidth_payments')->whereBetween('paid_date', [$from, $to])->sum('amount'),
            'due' => (float) DB::table('bandwidth_bills')->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as d')->value('d'),
        ];
        $byProvider = DB::table('bandwidth_bills as b')->join('bw_providers as p', 'p.id', '=', 'b.provider_id')->groupBy('p.id', 'p.name')
            ->selectRaw('p.name, SUM(b.amount - b.paid_amount) as due')->havingRaw('SUM(b.amount - b.paid_amount) > 0')->orderByDesc('due')->get();
        $providers = DB::table('bw_providers')->where('is_active', true)->orderBy('name')->get();
        $items = DB::table('bw_items')->where('is_active', true)->orderBy('name')->get();

        return view('bandwidth.bills', compact('bills', 'tiles', 'byProvider', 'providers', 'items', 'from', 'to', 'provider', 'status'));
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'provider_id' => ['required', 'exists:bw_providers,id'],
            'item_id' => ['nullable', 'exists:bw_items,id'],
            'bill_date' => ['required', 'date'],
            'bill_no' => ['nullable', 'string', 'max:60'],
            'qty' => ['nullable', 'numeric', 'min:0'],
            'rate' => ['nullable', 'numeric', 'min:0'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $amount = ($d['amount'] ?? '') !== '' ? (float) $d['amount'] : round((float) ($d['qty'] ?? 0) * (float) ($d['rate'] ?? 0), 2);
        if ($amount <= 0) {
            return back()->withErrors(['amount' => 'Amount (ba qty × rate) dao.'])->withInput();
        }

        DB::table('bandwidth_bills')->insert([
            'provider_id' => $d['provider_id'], 'item_id' => $d['item_id'] ?: null, 'bill_date' => $d['bill_date'],
            'bill_no' => ($d['bill_no'] ?? '') !== '' ? $d['bill_no'] : null, 'qty' => $d['qty'] ?? 0, 'rate' => $d['rate'] ?? 0,
            'amount' => $amount, 'paid_amount' => 0, 'status' => 'unpaid', 'note' => ($d['note'] ?? '') !== '' ? $d['note'] : null,
            'created_by' => auth()->user()->name, 'created_at' => now(), 'updated_at' => now(),
        ]);
        Cache::forget('dash_finance_cards');

        return back()->with('success', 'Bill add hoyeche: ৳ ' . number_format($amount, 2));
    }

    public function pay(Request $request, int $id)
    {
        $d = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Accounting::METHODS)],
            'paid_date' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        $err = $this->applyPayment('bandwidth_bills', 'amount', 'paid_amount', $id, (float) $d['amount'], 'bandwidth_payments', 'bill_id', [
            'paid_date' => $d['paid_date'], 'method' => $d['method'], 'reference' => ($d['reference'] ?? '') !== '' ? $d['reference'] : null,
            'created_by' => auth()->user()->name,
        ]);

        return back()->with($err ? 'error' : 'success', $err ?: 'Payment hoyeche. Cash book e taka-r kharcha dhoreche.');
    }

    public function destroy(int $id)
    {
        $b = DB::table('bandwidth_bills')->where('id', $id)->first();
        if (! $b || (float) $b->paid_amount > 0) {
            return back()->with('error', 'Payment hoye geche, delete kora jabe na.');
        }
        DB::table('bandwidth_bills')->where('id', $id)->delete();
        Cache::forget('dash_finance_cards');
        return back()->with('success', 'Bill delete hoyeche.');
    }
}
