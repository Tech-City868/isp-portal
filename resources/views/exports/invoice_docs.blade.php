<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Invoices - {{ config('isp.name') }}</title>
<style>
body{font-family:Arial,Helvetica,sans-serif;font-size:13px;margin:0;color:#111}
.inv{padding:28px 36px;page-break-after:always;max-width:700px;margin:0 auto}
.inv:last-child{page-break-after:auto}
h1{margin:0;font-size:20px}.muted{color:#555}
table{border-collapse:collapse;width:100%;margin-top:14px}td,th{border:1px solid #999;padding:6px 8px;text-align:left}th{background:#eee}.r{text-align:right}
.badge{display:inline-block;border:1px solid #333;padding:2px 8px;border-radius:4px;font-weight:bold}
.no-print{padding:10px 36px}@media print{.no-print{display:none}}
</style></head><body>
<div class="no-print"><button onclick="window.print()">Print / Save as PDF</button> ({{ $invoices->count() }} invoice)</div>
@foreach ($invoices as $inv)
<div class="inv">
    <h1>{{ config('isp.name') }}</h1>
    <div class="muted">Internet bill invoice</div>
    <table>
        <tr><th>Invoice no</th><td>{{ $inv->invoice_no }}</td><th>Month</th><td>{{ $inv->billing_month }}</td></tr>
        <tr><th>Client</th><td>{{ $inv->customer->name }}</td><th>Due date</th><td>{{ $inv->due_date->format('d M Y') }}</td></tr>
        <tr><th>Phone</th><td>{{ $inv->customer->phone }}</td><th>PPPoE ID</th><td>{{ $inv->customer->pppoe_username }}</td></tr>
        <tr><th>Package</th><td>{{ $inv->customer->package->name ?? '-' }}</td><th>Zone</th><td>{{ $inv->customer->zone->name ?? '-' }}</td></tr>
    </table>
    <table>
        <tr><th>Description</th><th class="r">Amount</th></tr>
        <tr><td>{{ $inv->customer->package->name ?? 'Internet' }} ({{ $inv->billing_month }})</td><td class="r">{{ number_format($inv->amount, 2) }}</td></tr>
        <tr><th>Paid</th><td class="r">{{ number_format($inv->paid_amount, 2) }}</td></tr>
        <tr><th>Due</th><td class="r"><b>{{ number_format($inv->due, 2) }}</b></td></tr>
    </table>
    <p>Status: <span class="badge">{{ strtoupper($inv->status) }}</span></p>
</div>
@endforeach
</body></html>
