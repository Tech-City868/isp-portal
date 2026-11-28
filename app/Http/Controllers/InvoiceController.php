<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Support\InvoiceFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $month = InvoiceFilter::month($request);

        $invoices = InvoiceFilter::query($request)->with('customer.zone', 'customer.package', 'customer.clientType', 'customer.connectionType')->withMax('payments', 'paid_at')
            ->orderByDesc('id')->paginate(25)->withQueryString();

        $names = $invoices->getCollection()->map(fn ($i) => $i->customer->pppoe_username)->all();
        $online = $names ? \App\Services\Usage::openSessions()->whereIn('username', $names)->distinct()->pluck('username')->all() : [];
        $prev = $invoices->getCollection()->isEmpty() ? collect() : \Illuminate\Support\Facades\DB::table('invoices')
            ->whereIn('customer_id', $invoices->getCollection()->pluck('customer_id'))->whereIn('status', ['unpaid', 'partial'])->where('billing_month', '<', $month)
            ->groupBy('customer_id')->selectRaw('customer_id, SUM(amount - paid_amount) as d')->pluck('d', 'customer_id');

        $m = fn () => Invoice::where('billing_month', $month);
        $tiles = [
            'paid' => $m()->where('status', 'paid')->count(),
            'unpaid' => $m()->whereIn('status', ['unpaid', 'partial'])->count(),
            'received' => (float) $m()->sum('paid_amount'),
            'due' => (float) Invoice::whereIn('status', ['unpaid', 'partial'])
                ->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as d')->value('d'),
            'generated' => (float) $m()->sum('amount'),
            'advance' => (float) $m()->whereColumn('paid_amount', '>', 'amount')
                ->selectRaw('COALESCE(SUM(paid_amount - amount), 0) as a')->value('a'),
            'monthly' => (float) Customer::whereNull('customers.reseller_id')->where('customers.status', 'active')
                ->where('customers.is_waiver', false)
                ->join('packages', 'packages.id', '=', 'customers.package_id')->sum('packages.price'),
        ];

        $qs = (string) $request->getQueryString();

        return view('invoices.index', array_merge(
            ClientListController::filterData(),
            compact('invoices', 'tiles', 'month', 'qs', 'online', 'prev')
        ));
    }

    public function generate(Request $request)
    {
        $data = $request->validate(['month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);
        Artisan::call('billing:generate', ['month' => $data['month']]);
        return redirect()->route('invoices.index', ['month' => $data['month']])
            ->with('success', trim(Artisan::output()));
    }

    public function show(Invoice $invoice)
    {
        $invoice->load('customer.package', 'payments');
        return view('invoices.show', compact('invoice'));
    }
}
