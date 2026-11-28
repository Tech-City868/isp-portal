<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Client list - {{ config('isp.name') }}</title>
<style>
body{font-family:Arial,Helvetica,sans-serif;font-size:12px;margin:16px;color:#111}
h1{font-size:18px;margin:0}.sub{color:#555;margin:2px 0 10px}
table{border-collapse:collapse;width:100%}th,td{border:1px solid #999;padding:4px 6px;text-align:left}th{background:#eee}
.no-print{margin-bottom:10px}@media print{.no-print{display:none}}
</style></head><body>
<div class="no-print"><button onclick="window.print()">Print / Save as PDF</button></div>
<h1>{{ config('isp.name') }}: Client list</h1>
<div class="sub">{{ now()->format('d M Y, h:i A') }} · {{ number_format($total) }} client{{ $total > $rows->count() ? ' (prothom ' . $rows->count() . ' ta dekhano hocche, filter chhoto koro)' : '' }}</div>
<table>
<thead><tr><th>#</th><th>Code</th><th>Name</th><th>Phone</th><th>PPPoE ID</th><th>Package</th><th>Zone</th><th>Status</th><th>Expiry</th></tr></thead>
<tbody>
@foreach ($rows as $i => $c)
<tr><td>{{ $i + 1 }}</td><td>{{ $c->customer_code }}</td><td>{{ $c->name }}</td><td>{{ $c->phone }}</td><td>{{ $c->pppoe_username }}</td>
<td>{{ $c->package->name ?? '-' }}</td><td>{{ $c->zone->name ?? '-' }}</td><td>{{ $c->status === 'disconnected' ? 'Left' : ucfirst($c->status) }}</td><td>{{ optional($c->expiry_date)->format('d M Y') }}</td></tr>
@endforeach
</tbody></table></body></html>
