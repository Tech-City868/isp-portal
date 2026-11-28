<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Payslip - {{ $emp->name }} - {{ $p->month }}</title>
<style>
body{font-family:Arial,Helvetica,sans-serif;font-size:13px;margin:0;color:#111}
.slip{max-width:720px;margin:20px auto;padding:28px 36px;border:1px solid #999}
h1{margin:0;font-size:20px}.muted{color:#555}
table{border-collapse:collapse;width:100%;margin-top:12px}td,th{border:1px solid #999;padding:6px 8px;text-align:left}th{background:#eee}.r{text-align:right}
.sign{display:flex;justify-content:space-between;margin-top:60px}.sign div{border-top:1px solid #333;padding-top:4px;width:200px;text-align:center}
.no-print{max-width:720px;margin:10px auto}@media print{.no-print{display:none}.slip{border:0;margin:0}}
</style></head><body>
<div class="no-print"><button onclick="window.print()">Print / Save as PDF</button></div>
<div class="slip">
    <h1>{{ config('isp.name') }}</h1>
    <div class="muted">Payslip: {{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $p->month)->format('F Y') }}</div>
    <table>
        <tr><th>Employee</th><td>{{ $emp->name }}</td><th>Code</th><td>{{ $emp->emp_code }}</td></tr>
        <tr><th>Department</th><td>{{ $emp->dept ?: '-' }}</td><th>Position</th><td>{{ $emp->pos ?: '-' }}</td></tr>
        <tr><th>Joining date</th><td>{{ \Illuminate\Support\Carbon::parse($emp->joining_date)->format('d M Y') }}</td><th>Status</th><td>{{ strtoupper($p->status) }}{{ $p->paid_at ? ' (' . \Illuminate\Support\Carbon::parse($p->paid_at)->format('d M Y') . ')' : '' }}</td></tr>
    </table>
    <table>
        <tr><th>Description</th><th class="r">Earning</th><th class="r">Deduction</th></tr>
        <tr><td>Basic salary</td><td class="r">{{ number_format($p->basic, 2) }}</td><td></td></tr>
        @foreach ($items as $it)
            <tr><td>{{ $it->name }}</td><td class="r">{{ $it->type === 'earning' ? number_format($it->amount, 2) : '' }}</td><td class="r">{{ $it->type === 'deduction' ? number_format($it->amount, 2) : '' }}</td></tr>
        @endforeach
        <tr><th>Total</th><th class="r">{{ number_format($p->basic + $p->earnings, 2) }}</th><th class="r">{{ number_format($p->deductions + $p->absent_deduction, 2) }}</th></tr>
        <tr><th colspan="2">Net salary payable</th><th class="r">{{ number_format($p->net, 2) }}</th></tr>
    </table>
    <div class="sign"><div>Employee</div><div>Authorized signature</div></div>
</div>
</body></html>
