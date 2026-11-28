<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Income;
use App\Services\Accounting;
use App\Services\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function stock()
    {
        $rows = Inventory::rows();
        $sales = DB::table('inv_sales as s')->join('inv_items as i', 'i.id', '=', 's.item_id')->leftJoin('customers as c', 'c.id', '=', 's.customer_id')
            ->orderByDesc('s.id')->limit(15)->get(['s.*', 'i.name as item', 'c.name as client']);
        $issues = DB::table('inv_issues as s')->join('inv_items as i', 'i.id', '=', 's.item_id')->leftJoin('customers as c', 'c.id', '=', 's.customer_id')
            ->orderByDesc('s.id')->limit(15)->get(['s.*', 'i.name as item', 'c.name as client']);

        return view('inventory.stock', compact('rows', 'sales', 'issues'));
    }

    private function findClient(?string $v): ?int
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        return Customer::where('pppoe_username', $v)->orWhere('customer_code', $v)->orWhere('phone', $v)->value('id');
    }

    public function sell(Request $request)
    {
        $d = $request->validate([
            'item_id' => ['required', 'exists:inv_items,id'],
            'qty' => ['required', 'numeric', 'min:0.01'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'method' => ['required', Rule::in(Accounting::METHODS)],
            'sale_date' => ['required', 'date', 'before_or_equal:today'],
            'client' => ['nullable', 'string', 'max:64'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $customerId = $this->findClient($d['client'] ?? null);
        if (($d['client'] ?? '') !== '' && ! $customerId) {
            return back()->withErrors(['sell' => 'Ei client paoa jayni (PPPoE ID / code / phone).'])->withInput();
        }

        $err = null;
        DB::transaction(function () use ($d, $customerId, &$err) {
            $item = DB::table('inv_items')->where('id', $d['item_id'])->lockForUpdate()->first();
            $stock = Inventory::stockOf((int) $d['item_id']);
            if ($stock + 0.0001 < (float) $d['qty']) {
                $err = "Stock kom: {$item->name} e ekhon " . (float) $stock . " {$item->unit} ache.";
                return;
            }

            $amount = round((float) $d['qty'] * (float) $d['unit_price'], 2);
            $income = Income::create([
                'income_date' => $d['sale_date'], 'category_id' => null, 'type' => 'product', 'amount' => $amount, 'method' => $d['method'],
                'reference' => null, 'customer_id' => $customerId, 'created_by' => auth()->user()->name,
                'note' => 'Sale: ' . $item->name . ' × ' . (float) $d['qty'] . (($d['note'] ?? '') !== '' ? ' · ' . $d['note'] : ''),
            ]);

            DB::table('inv_sales')->insert([
                'item_id' => $d['item_id'], 'sale_date' => $d['sale_date'], 'qty' => $d['qty'], 'unit_price' => $d['unit_price'], 'amount' => $amount,
                'method' => $d['method'], 'customer_id' => $customerId, 'income_id' => $income->id,
                'note' => ($d['note'] ?? '') !== '' ? $d['note'] : null, 'created_by' => auth()->user()->name, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        if ($err) {
            return back()->withErrors(['sell' => $err])->withInput();
        }
        Cache::forget('dash_finance_cards');

        return back()->with('success', 'Sale hoyeche. Income (Product sales) ar stock update hoyeche.');
    }

    public function issue(Request $request)
    {
        $d = $request->validate([
            'item_id' => ['required', 'exists:inv_items,id'],
            'qty' => ['required', 'numeric', 'min:0.01'],
            'issue_date' => ['required', 'date', 'before_or_equal:today'],
            'client' => ['nullable', 'string', 'max:64'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $customerId = $this->findClient($d['client'] ?? null);
        if (($d['client'] ?? '') !== '' && ! $customerId) {
            return back()->withErrors(['issue' => 'Ei client paoa jayni (PPPoE ID / code / phone).'])->withInput();
        }

        $err = null;
        DB::transaction(function () use ($d, $customerId, &$err) {
            $item = DB::table('inv_items')->where('id', $d['item_id'])->lockForUpdate()->first();
            $stock = Inventory::stockOf((int) $d['item_id']);
            if ($stock + 0.0001 < (float) $d['qty']) {
                $err = "Stock kom: {$item->name} e ekhon " . (float) $stock . " {$item->unit} ache.";
                return;
            }
            DB::table('inv_issues')->insert([
                'item_id' => $d['item_id'], 'issue_date' => $d['issue_date'], 'qty' => $d['qty'], 'customer_id' => $customerId,
                'note' => ($d['note'] ?? '') !== '' ? $d['note'] : null, 'created_by' => auth()->user()->name, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        if ($err) {
            return back()->withErrors(['issue' => $err])->withInput();
        }
        Cache::forget('dash_finance_cards');

        return back()->with('success', 'Stock issue hoyeche (cost expense e dhoreche).');
    }
}
