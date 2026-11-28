<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Support\ClientFilter;
use App\Support\ExportColumns;
use App\Support\InvoiceFilter;
use Illuminate\Http\Request;

class ExportController extends Controller
{
    private const CLIENT_WITH = ['package', 'zone', 'subZone', 'box', 'clientType', 'connectionType', 'billingStatus', 'protocolType', 'district', 'upazila', 'profile'];
    private const INVOICE_WITH = ['customer.package', 'customer.zone', 'customer.subZone', 'customer.box'];

    private function cell($v)
    {
        if (is_string($v) && preg_match('/^[=+\-@\t\r]/', $v)) {
            return "'" . $v;
        }
        return $v;
    }

    private function csv(string $name, array $head, \Closure $rows)
    {
        return response()->streamDownload(function () use ($head, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $head);
            $rows($out);
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function clientQuery(Request $request)
    {
        return ClientFilter::apply(Customer::query()->whereNull('reseller_id'), $request)->with(self::CLIENT_WITH);
    }

    public function clients(Request $request)
    {
        $all = ExportColumns::clients();
        $keys = ExportColumns::pick($request, $all);
        $q = $this->clientQuery($request)->orderBy('id');

        return $this->csv('clients-' . now()->format('Ymd-His') . '.csv', ExportColumns::labels($all, $keys),
            function ($out) use ($q, $keys) {
                $i = 0;
                $q->chunk(500, function ($rows) use ($out, $keys, &$i) {
                    foreach ($rows as $c) {
                        $i++;
                        fputcsv($out, array_map(fn ($k) => $this->cell(ExportColumns::client($k, $c, $i)), $keys));
                    }
                });
            });
    }

    public function clientsPrint(Request $request)
    {
        $all = ExportColumns::clients();
        $keys = ExportColumns::pick($request, $all);
        $total = (clone $this->clientQuery($request))->count();

        $rows = [];
        foreach ($this->clientQuery($request)->orderBy('id')->limit(3000)->get() as $i => $c) {
            $rows[] = array_map(fn ($k) => ExportColumns::client($k, $c, $i + 1), $keys);
        }

        return view('exports.table', [
            'title' => 'Client list', 'headers' => ExportColumns::labels($all, $keys), 'rows' => $rows, 'total' => $total,
        ]);
    }

    public function invoices(Request $request)
    {
        $all = ExportColumns::invoices();
        $keys = ExportColumns::pick($request, $all);
        $q = InvoiceFilter::query($request)->with(self::INVOICE_WITH)->orderBy('id');
        $month = InvoiceFilter::month($request);

        return $this->csv("billing-{$month}-" . now()->format('His') . '.csv', ExportColumns::labels($all, $keys),
            function ($out) use ($q, $keys) {
                $i = 0;
                $q->chunk(500, function ($rows) use ($out, $keys, &$i) {
                    foreach ($rows as $inv) {
                        $i++;
                        fputcsv($out, array_map(fn ($k) => $this->cell(ExportColumns::invoice($k, $inv, $i)), $keys));
                    }
                });
            });
    }

    public function invoicesPrint(Request $request)
    {
        $all = ExportColumns::invoices();
        $keys = ExportColumns::pick($request, $all);
        $total = InvoiceFilter::query($request)->count();
        $month = InvoiceFilter::month($request);

        $rows = [];
        foreach (InvoiceFilter::query($request)->with(self::INVOICE_WITH)->orderBy('id')->limit(3000)->get() as $i => $inv) {
            $rows[] = array_map(fn ($k) => ExportColumns::invoice($k, $inv, $i + 1), $keys);
        }

        return view('exports.table', [
            'title' => "Billing list ({$month})", 'headers' => ExportColumns::labels($all, $keys), 'rows' => $rows, 'total' => $total,
        ]);
    }

    public function invoiceDocs(Request $request)
    {
        $data = $request->validate(['ids' => ['required', 'array', 'max:300'], 'ids.*' => ['integer']]);
        $invoices = Invoice::with('customer.package', 'customer.zone', 'payments')->whereIn('id', $data['ids'])->orderBy('id')->get();
        return view('exports.invoice_docs', compact('invoices'));
    }
}
