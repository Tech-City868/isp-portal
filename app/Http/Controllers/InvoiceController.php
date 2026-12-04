<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Support\InvoiceFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $month = InvoiceFilter::month($request);
        $billingZone = trim((string) $request->query('billing_zone', ''));

        $baseQuery = InvoiceFilter::query($request)
            ->with('customer.zone', 'customer.package', 'customer.clientType', 'customer.connectionType')
            ->withMax('payments', 'paid_at');

        if ($billingZone !== '') {
            $baseQuery->whereHas('customer.zone', function ($q) use ($billingZone) {
                $q->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($billingZone)]);
            });
        }

        if ($request->query('export') === 'csv') {
            return $this->exportZoneCsv(clone $baseQuery, $month, $billingZone);
        }

        $invoices = $baseQuery->orderByDesc('id')->paginate(25)->withQueryString();

        $names = $invoices->getCollection()->map(fn ($i) => $i->customer->pppoe_username)->filter()->all();
        $online = $names ? \App\Services\Usage::openSessions()->whereIn('username', $names)->distinct()->pluck('username')->all() : [];
        $prev = $invoices->getCollection()->isEmpty() ? collect() : DB::table('invoices')
            ->whereIn('customer_id', $invoices->getCollection()->pluck('customer_id'))
            ->whereIn('status', ['unpaid', 'partial'])
            ->where('billing_month', '<', $month)
            ->groupBy('customer_id')
            ->selectRaw('customer_id, SUM(amount - paid_amount) as d')
            ->pluck('d', 'customer_id');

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

        $zoneTypes = ['Cash', 'App', 'Bkash/Nagad'];
        $zoneStats = collect($zoneTypes)->map(function ($zName) use ($month) {
            $lower = mb_strtolower($zName);
            $rows = Invoice::query()
                ->where('billing_month', $month)
                ->whereHas('customer.zone', fn ($q) => $q->whereRaw('LOWER(TRIM(name)) = ?', [$lower]))
                ->selectRaw('
                    COUNT(*) as total_users,
                    COUNT(DISTINCT customer_id) as unique_clients,
                    COALESCE(SUM(amount), 0) as total_bill,
                    COALESCE(SUM(paid_amount), 0) as total_paid,
                    COALESCE(SUM(CASE WHEN status IN ("unpaid", "partial") AND amount > paid_amount THEN amount - paid_amount ELSE 0 END), 0) as total_due
                ')
                ->first();

            return [
                'key' => $zName,
                'label' => $zName,
                'total_users' => (int) ($rows->total_users ?? 0),
                'unique_clients' => (int) ($rows->unique_clients ?? 0),
                'total_bill' => (float) ($rows->total_bill ?? 0),
                'total_paid' => (float) ($rows->total_paid ?? 0),
                'total_due' => (float) ($rows->total_due ?? 0),
            ];
        });

        $qs = (string) $request->getQueryString();

        return view('invoices.index', array_merge(
            ClientListController::filterData(),
            compact('invoices', 'tiles', 'month', 'qs', 'online', 'prev', 'zoneStats', 'billingZone')
        ));
    }

    private function exportZoneCsv($query, string $month, string $billingZone): StreamedResponse
    {
        $safeZone = $billingZone !== '' ? preg_replace('/[^A-Za-z0-9_-]+/', '_', $billingZone) : 'All_Zones';
        $filename = "billing_{$month}_{$safeZone}.csv";

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Invoice No', 'Client Code', 'PPPoE / ID', 'Customer Name', 'Mobile',
                'Zone', 'Package', 'Billing Month', 'Amount', 'Paid', 'Due', 'Status'
            ]);

            $query->orderBy('id')->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $inv) {
                    $c = $inv->customer;
                    $due = max(0, (float) $inv->amount - (float) $inv->paid_amount);
                    fputcsv($out, [
                        $inv->invoice_no ?? $inv->id,
                        $c->customer_code ?? '',
                        $c->pppoe_username ?? '',
                        $c->name ?? '',
                        $c->phone ?? '',
                        $c->zone->name ?? '',
                        $c->package->name ?? '',
                        $inv->billing_month,
                        number_format((float) $inv->amount, 2, '.', ''),
                        number_format((float) $inv->paid_amount, 2, '.', ''),
                        number_format($due, 2, '.', ''),
                        $inv->status,
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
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
