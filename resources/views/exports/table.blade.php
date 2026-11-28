<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>{{ $title }} - {{ config('isp.name') }}</title>
<style>
@page { size: landscape; margin: 8mm; }
body{font-family:Arial,Helvetica,sans-serif;font-size:10px;margin:12px;color:#111}
h1{font-size:16px;margin:0}.sub{color:#555;margin:2px 0 8px}
table{border-collapse:collapse;width:100%}th,td{border:1px solid #999;padding:3px 5px;text-align:left;word-break:break-word}th{background:#eee}
.no-print{margin-bottom:8px}@media print{.no-print{display:none}}
</style></head><body>
<div class="no-print"><button onclick="window.print()">Print / Save as PDF</button></div>
<h1>{{ config('isp.name') }}: {{ $title }}</h1>
<div class="sub">{{ now()->format('d M Y, h:i A') }} · {{ number_format($total) }} row{{ $total > count($rows) ? ' (prothom ' . count($rows) . ' ta dekhano hocche, filter chhoto koro)' : '' }}</div>
<table>
<thead><tr>@foreach ($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
<tbody>
@foreach ($rows as $r)
<tr>@foreach ($r as $v)<td>{{ $v }}</td>@endforeach</tr>
@endforeach
</tbody></table></body></html>
