<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AppliesPayments;
use App\Services\Accounting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BandwidthSaleController extends Controller
{
    use AppliesPayments;

    public function index(Request $request)
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month')) ? $request->query('month') : now()->format('Y-m');
        $client = ctype_digit((string) $request->query('client')) ? (int) $request->query('client') : null;
        $status = in_array($request->query('status'), ['unpaid', 'partial', 'paid'], true) ? $request->query('status') : null;

        $base = fn () => DB::table('bandwidth_sales as s')->join('bw_clients as c', 'c.id', '=', 's.client_id')->where('s.month', $month)
            ->when($client, fn ($q) => $q->where('s.client_id', $client))->when($status, fn ($q) => $q->where('s.status', $status));

        $sales = $base()->select('s.*', 'c.name as client')->orderBy('c.name')->paginate(30)->withQueryString();

        $start = $month . '-01';
        $end = Carbon::parse($start)->endOfMonth()->toDateString();
        $tiles = [
            'billed' => (float) $base()->sum('s.amount'),
            'received' => (float) DB::table('bandwidth_receipts')->whereBetween('received_date', [$start, $end])->sum('amount'),
            'due' => (float) DB::table('bandwidth_sales')->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as d')->value('d'),
        ];
        $clients = DB::table('bw_clients')->where('is_active', true)->orderBy('name')->get();

        return view('bandwidth.sales', compact('sales', 'tiles', 'clients', 'month', 'client', 'status'));
    }

    public function generate(Request $request)
    {
        $d = $request->validate(['month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);
        $due = Carbon::createFromFormat('Y-m-d', $d['month'] . '-10')->toDateString();
        $n = 0;

        foreach (DB::table('bw_clients')->where('is_active', true)->where('mbps', '>', 0)->where('rate', '>', 0)->get() as $c) {
            if (DB::table('bandwidth_sales')->where('client_id', $c->id)->where('month', $d['month'])->exists()) {
                continue;
            }
            DB::table('bandwidth_sales')->insert([
                'client_id' => $c->id, 'sale_date' => $d['month'] . '-01', 'month' => $d['month'], 'qty' => $c->mbps, 'rate' => $c->rate,
                'amount' => round((float) $c->mbps * (float) $c->rate, 2), 'paid_amount' => 0, 'status' => 'unpaid', 'due_date' => $due,
                'created_by' => auth()->user()->name, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $n++;
        }

        return redirect()->route('bandwidth.sales', ['month' => $d['month']])->with('success', "{$n} ta notun sale bill toiri hoyeche.");
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'client_id' => ['required', 'exists:bw_clients,id'],
            'month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'qty' => ['nullable', 'numeric', 'min:0'], 'rate' => ['nullable', 'numeric', 'min:0'], 'amount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $amount = ($d['amount'] ?? '') !== '' ? (float) $d['amount'] : round((float) ($d['qty'] ?? 0) * (float) ($d['rate'] ?? 0), 2);
        if ($amount <= 0) {
            return back()->withErrors(['amount' => 'Amount (ba Mbps × rate) dao.'])->withInput();
        }
        if (DB::table('bandwidth_sales')->where('client_id', $d['client_id'])->where('month', $d['month'])->exists()) {
            return back()->withErrors(['month' => 'Ei client er ei mash er bill age-i ache.'])->withInput();
        }

        DB::table('bandwidth_sales')->insert([
            'client_id' => $d['client_id'], 'sale_date' => $d['month'] . '-01', 'month' => $d['month'], 'qty' => $d['qty'] ?? 0, 'rate' => $d['rate'] ?? 0,
            'amount' => $amount, 'paid_amount' => 0, 'status' => 'unpaid', 'due_date' => $d['month'] . '-10',
            'note' => ($d['note'] ?? '') !== '' ? $d['note'] : null, 'created_by' => auth()->user()->name, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return redirect()->route('bandwidth.sales', ['month' => $d['month']])->with('success', 'Sale bill add hoyeche.');
    }

    public function receive(Request $request, int $id)
    {
        $d = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Accounting::METHODS)],
            'received_date' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        $err = $this->applyPayment('bandwidth_sales', 'amount', 'paid_amount', $id, (float) $d['amount'], 'bandwidth_receipts', 'sale_id', [
            'received_date' => $d['received_date'], 'method' => $d['method'], 'reference' => ($d['reference'] ?? '') !== '' ? $d['reference'] : null,
            'created_by' => auth()->user()->name,
        ]);

        return back()->with($err ? 'error' : 'success', $err ?: 'Taka receive hoyeche.');
    }

    public function destroy(int $id)
    {
        $s = DB::table('bandwidth_sales')->where('id', $id)->first();
        if (! $s || (float) $s->paid_amount > 0) {
            return back()->with('error', 'Taka receive hoye geche, delete kora jabe na.');
        }
        DB::table('bandwidth_sales')->where('id', $id)->delete();
        Cache::forget('dash_finance_cards');
        return back()->with('success', 'Delete hoyeche.');
    }
}
