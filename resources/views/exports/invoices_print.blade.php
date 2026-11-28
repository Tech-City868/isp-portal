<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Billing list - {{ config('isp.name') }}</title>
<style>
body{font-family:Arial,Helvetica,sans-serif;font-size:12px;margin:16px;color:#111}
h1{font-size:18px;margin:0}.sub{color:#555;margin:2px 0 10px}
table{border-collapse:collapse;width:100%}th,td{border:1px solid #999;padding:4px 6px;text-align:left}th{background:#eee}.r{text-align:right}
.no-print{margin-bottom:10px}@media print{.no-print{display:none}}
</style></head><body>
<div class="no-print"><button onclick="window.print()">Print / Save as PDF</button></div>
<h1>{{ config('isp.name') }}: Billing list ({{ $month }})</h1>
<div class="sub">{{ now()->format('d M Y, h:i A') }} · {{ number_format($total) }} invoice{{ $total > $rows->count() ? ' (prothom ' . $rows->count() . ' ta)' : '' }}</div>
<table>
<thead><tr><th>#</th><th>Invoice</th><th>Client</th><th>PPPoE ID</th><th>Zone</th><th class="r">Amount</th><th class="r">Paid</th><th class="r">Due</th><th>Status</th><th>Due date</th></tr></thead>
<tbody>
@foreach ($rows as $i => $inv)
<tr><td>{{ $i + 1 }}</td><td>{{ $inv->invoice_no }}</td><td>{{ $inv->customer->name }}</td><td>{{ $inv->customer->pppoe_username }}</td><td>{{ $inv->customer->zone->name ?? '-' }}</td>
<td class="r">{{ number_format($inv->amount, 2) }}</td><td class="r">{{ number_format($inv->paid_amount, 2) }}</td><td class="r">{{ number_format($inv->due, 2) }}</td><td>{{ ucfirst($inv->status) }}</td><td>{{ $inv->due_date->format('d M Y') }}</td></tr>
@endforeach
<tr><th colspan="5" class="r">Total</th><th class="r">{{ number_format($rows->sum('amount'), 2) }}</th><th class="r">{{ number_format($rows->sum('paid_amount'), 2) }}</th><th class="r">{{ number_format($rows->sum(fn ($x) => $x->due), 2) }}</th><th colspan="2"></th></tr>
</tbody></table></body></html>
