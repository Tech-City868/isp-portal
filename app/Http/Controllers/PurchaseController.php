<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AppliesPayments;
use App\Http\Controllers\Concerns\ParsesDates;
use App\Services\Accounting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PurchaseController extends Controller
{
    use AppliesPayments, ParsesDates;

    public function index(Request $request)
    {
        $from = $this->d($request->query('from'), now()->startOfMonth()->toDateString());
        $to = $this->d($request->query('to'), today()->toDateString());
        $supplier = ctype_digit((string) $request->query('supplier')) ? (int) $request->query('supplier') : null;
        $status = in_array($request->query('status'), ['unpaid', 'partial', 'paid'], true) ? $request->query('status') : null;

        $base = fn () => DB::table('purchases as p')->join('suppliers as s', 's.id', '=', 'p.supplier_id')
            ->whereBetween('p.purchase_date', [$from, $to])
            ->when($supplier, fn ($q) => $q->where('p.supplier_id', $supplier))->when($status, fn ($q) => $q->where('p.status', $status));

        $rows = $base()->select('p.*', 's.name as supplier')->orderByDesc('p.purchase_date')->orderByDesc('p.id')->paginate(25)->withQueryString();
        $tiles = [
            'total' => (float) $base()->sum('p.total'),
            'paid' => (float) DB::table('purchase_payments')->whereBetween('paid_date', [$from, $to])->sum('amount'),
            'due' => (float) DB::table('purchases')->selectRaw('COALESCE(SUM(total - paid), 0) as d')->value('d'),
        ];
        $suppliers = DB::table('suppliers')->where('is_active', true)->orderBy('name')->get();

        return view('purchases.index', compact('rows', 'tiles', 'suppliers', 'from', 'to', 'supplier', 'status'));
    }

    public function create()
    {
        return view('purchases.create', [
            'suppliers' => DB::table('suppliers')->where('is_active', true)->orderBy('name')->get(),
            'items' => DB::table('inv_items')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'invoice_no' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array'],
            'lines.*.item_id' => ['nullable', 'exists:inv_items,id'],
            'lines.*.qty' => ['nullable', 'numeric', 'min:0'],
            'lines.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'paid' => ['nullable', 'numeric', 'min:0'],
            'method' => ['required', Rule::in(Accounting::METHODS)],
        ]);

        $lines = [];
        foreach ($d['lines'] as $l) {
            $qty = (float) ($l['qty'] ?? 0);
            if (empty($l['item_id']) || $qty <= 0) {
                continue;
            }
            $price = (float) ($l['unit_price'] ?? 0);
            $lines[] = ['item_id' => (int) $l['item_id'], 'qty' => $qty, 'unit_price' => $price, 'amount' => round($qty * $price, 2)];
        }
        if (! $lines) {
            return back()->withErrors(['lines' => 'Kom-pokkhe ekta item (qty soho) dao.'])->withInput();
        }

        $total = round(array_sum(array_column($lines, 'amount')), 2);
        $paid = round((float) ($d['paid'] ?? 0), 2);
        if ($total <= 0) {
            return back()->withErrors(['lines' => 'Total 0 hote pare na. Unit price dao.'])->withInput();
        }
        if ($paid > $total + 0.001) {
            return back()->withErrors(['paid' => 'Paid (৳ ' . number_format($paid, 2) . ') total (৳ ' . number_format($total, 2) . ') er beshi hote pare na.'])->withInput();
        }

        $id = DB::transaction(function () use ($d, $lines, $total, $paid) {
            $id = DB::table('purchases')->insertGetId([
                'supplier_id' => $d['supplier_id'], 'invoice_no' => ($d['invoice_no'] ?? '') !== '' ? $d['invoice_no'] : null,
                'purchase_date' => $d['purchase_date'], 'total' => $total, 'paid' => $paid,
                'status' => $paid >= $total - 0.001 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
                'note' => ($d['note'] ?? '') !== '' ? $d['note'] : null, 'created_by' => auth()->user()->name, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($lines as $l) {
                DB::table('purchase_lines')->insert($l + ['purchase_id' => $id]);
            }
            if ($paid > 0) {
                DB::table('purchase_payments')->insert([
                    'purchase_id' => $id, 'paid_date' => $d['purchase_date'], 'amount' => $paid, 'method' => $d['method'],
                    'reference' => ($d['invoice_no'] ?? '') !== '' ? $d['invoice_no'] : null, 'created_by' => auth()->user()->name,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            return $id;
        });
        Cache::forget('dash_finance_cards');

        return redirect()->route('purchases.show', $id)->with('success', 'Purchase add hoyeche, stock barche.');
    }

    public function show(int $id)
    {
        $p = DB::table('purchases as p')->join('suppliers as s', 's.id', '=', 'p.supplier_id')->where('p.id', $id)->first(['p.*', 's.name as supplier']);
        abort_unless($p, 404);
        $lines = DB::table('purchase_lines as l')->join('inv_items as i', 'i.id', '=', 'l.item_id')->where('l.purchase_id', $id)->get(['l.*', 'i.name', 'i.unit']);
        $payments = DB::table('purchase_payments')->where('purchase_id', $id)->orderBy('paid_date')->get();

        return view('purchases.show', compact('p', 'lines', 'payments'));
    }

    public function pay(Request $request, int $id)
    {
        $d = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Accounting::METHODS)],
            'paid_date' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        $err = $this->applyPayment('purchases', 'total', 'paid', $id, (float) $d['amount'], 'purchase_payments', 'purchase_id', [
            'paid_date' => $d['paid_date'], 'method' => $d['method'], 'reference' => ($d['reference'] ?? '') !== '' ? $d['reference'] : null,
            'created_by' => auth()->user()->name,
        ]);

        return back()->with($err ? 'error' : 'success', $err ?: 'Payment hoyeche.');
    }

    public function destroy(int $id)
    {
        $p = DB::table('purchases')->where('id', $id)->first();
        if (! $p || (float) $p->paid > 0) {
            return back()->with('error', 'Payment hoye geche, delete kora jabe na.');
        }

        // Stock kome jabe, tai age check: ei purchase er item gulo ber kora hoyeche ki
        foreach (DB::table('purchase_lines')->where('purchase_id', $id)->get() as $l) {
            if (\App\Services\Inventory::stockOf((int) $l->item_id) - (float) $l->qty < -0.0001) {
                return back()->with('error', 'Ei purchase er kichu item age-i sell/issue hoye geche, delete kora jabe na.');
            }
        }

        DB::table('purchases')->where('id', $id)->delete();
        Cache::forget('dash_finance_cards');
        return redirect()->route('purchases.index')->with('success', 'Purchase delete hoyeche.');
    }
}
