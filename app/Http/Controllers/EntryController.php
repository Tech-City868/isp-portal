<?php

namespace App\Http\Controllers;

use App\Models\AccountCategory;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Income;
use App\Services\Accounting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class EntryController extends Controller
{
    private function cfg(string $kind): array
    {
        $all = [
            'income' => ['model' => Income::class, 'date' => 'income_date', 'label' => 'Income'],
            'expense' => ['model' => Expense::class, 'date' => 'expense_date', 'label' => 'Expense'],
        ];
        abort_unless(isset($all[$kind]), 404);
        return $all[$kind];
    }

    private function dateParam($v, string $default): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? (string) $v : $default;
    }

    private function cats(string $kind)
    {
        return AccountCategory::where('type', $kind)->where('is_active', true)->orderBy('name')->get();
    }

    public function daily(Request $request, string $kind)
    {
        $cfg = $this->cfg($kind);
        $date = $this->dateParam($request->query('date'), today()->toDateString());
        $model = $cfg['model'];
        $rows = $model::with('category')->where($cfg['date'], $date)->orderByDesc('id')->get();
        $categories = $this->cats($kind);

        return view('accounts.daily', compact('cfg', 'kind', 'date', 'rows', 'categories'));
    }

    public function store(Request $request, string $kind)
    {
        $cfg = $this->cfg($kind);

        $rules = [
            'date' => ['required', 'date', 'before_or_equal:today'],
            'category_id' => ['nullable', Rule::exists('account_categories', 'id')->where('type', $kind)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:100000000'],
            'method' => ['required', Rule::in(Accounting::METHODS)],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
        if ($kind === 'income') {
            $rules['type'] = ['required', Rule::in(['service', 'product', 'other'])];
            $rules['client'] = ['nullable', 'string', 'max:64'];
        } else {
            $rules['paid_to'] = ['nullable', 'string', 'max:150'];
        }
        $d = $request->validate($rules);

        $row = [
            $cfg['date'] => $d['date'],
            'category_id' => $d['category_id'] ?: null,
            'amount' => round((float) $d['amount'], 2),
            'method' => $d['method'],
            'reference' => ($d['reference'] ?? '') !== '' ? $d['reference'] : null,
            'note' => ($d['note'] ?? '') !== '' ? $d['note'] : null,
            'created_by' => auth()->user()->name,
        ];

        if ($kind === 'income') {
            $row['type'] = $d['type'];
            $row['customer_id'] = null;
            if (($d['client'] ?? '') !== '') {
                $c = Customer::where('pppoe_username', $d['client'])->orWhere('customer_code', $d['client'])->orWhere('phone', $d['client'])->first();
                if (! $c) {
                    return back()->withErrors(['client' => 'Ei PPPoE ID / code / phone er client paoa jayni.'])->withInput();
                }
                $row['customer_id'] = $c->id;
            }
        } else {
            $row['paid_to'] = ($d['paid_to'] ?? '') !== '' ? $d['paid_to'] : null;
        }

        $cfg['model']::create($row);
        Cache::forget('dash_finance_cards');

        return redirect()->route('accounts.entries', ['kind' => $kind, 'date' => $d['date']])
            ->with('success', $cfg['label'] . ' add hoyeche: ৳ ' . number_format($row['amount'], 2));
    }

    public function destroy(string $kind, int $id)
    {
        $cfg = $this->cfg($kind);
        $cfg['model']::findOrFail($id)->delete();
        Cache::forget('dash_finance_cards');
        return back()->with('success', 'Delete hoyeche.');
    }

    public function history(Request $request, string $kind)
    {
        $cfg = $this->cfg($kind);
        $model = $cfg['model'];
        $dc = $cfg['date'];

        $from = $this->dateParam($request->query('from'), now()->startOfMonth()->toDateString());
        $to = $this->dateParam($request->query('to'), today()->toDateString());
        $q = trim((string) $request->query('q', ''));

        $query = $model::with('category')->where($dc, '>=', $from)->where($dc, '<=', $to)
            ->when(ctype_digit((string) $request->query('category')), fn ($x) => $x->where('category_id', (int) $request->query('category')))
            ->when(in_array($request->query('method'), Accounting::METHODS, true), fn ($x) => $x->where('method', $request->query('method')))
            ->when($kind === 'income' && in_array($request->query('type'), ['service', 'product', 'other'], true), fn ($x) => $x->where('type', $request->query('type')))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('note', 'like', "%{$q}%")->orWhere('reference', 'like', "%{$q}%")
                ->when($kind === 'expense', fn ($y) => $y->orWhere('paid_to', 'like', "%{$q}%"))));

        $total = (float) (clone $query)->sum('amount');

        if ($request->query('export') === 'csv') {
            $name = "{$kind}-{$from}-to-{$to}.csv";
            return response()->streamDownload(function () use ($query, $kind, $dc) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, $kind === 'income'
                    ? ['Date', 'Category', 'Type', 'Amount', 'Method', 'Reference', 'Note', 'By']
                    : ['Date', 'Category', 'Amount', 'Method', 'Paid to', 'Reference', 'Note', 'By']);
                (clone $query)->orderBy($dc)->orderBy('id')->chunk(500, function ($rows) use ($out, $kind, $dc) {
                    foreach ($rows as $r) {
                        $cell = fn ($v) => (is_string($v) && preg_match('/^[=+\-@\t\r]/', $v)) ? "'" . $v : $v;
                        fputcsv($out, array_map($cell, $kind === 'income'
                            ? [$r->$dc->toDateString(), $r->category->name ?? '', $r->type, $r->amount, $r->method, $r->reference, $r->note, $r->created_by]
                            : [$r->$dc->toDateString(), $r->category->name ?? '', $r->amount, $r->method, $r->paid_to, $r->reference, $r->note, $r->created_by]));
                    }
                });
                fclose($out);
            }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $rows = $query->orderByDesc($dc)->orderByDesc('id')->paginate(30)->withQueryString();
        $categories = AccountCategory::where('type', $kind)->orderBy('name')->get();

        return view('accounts.history', compact('cfg', 'kind', 'rows', 'total', 'from', 'to', 'categories'));
    }
}
