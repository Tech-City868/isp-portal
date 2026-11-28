<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersReports;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HrReportController extends Controller
{
    use RendersReports;

    public function salarySheet(Request $request)
    {
        $month = $this->monthIn($request);

        $data = DB::table('payrolls as p')->join('employees as e', 'e.id', '=', 'p.employee_id')
            ->leftJoin('departments as d', 'd.id', '=', 'e.department_id')->leftJoin('positions as ps', 'ps.id', '=', 'e.position_id')
            ->where('p.month', $month)->orderBy('e.name')->get(['p.*', 'e.name', 'e.emp_code', 'd.name as dept', 'ps.name as pos']);

        $rows = [];
        $t = ['basic' => 0, 'earn' => 0, 'ded' => 0, 'abs' => 0, 'net' => 0];
        foreach ($data as $i => $r) {
            $rows[] = [$i + 1, $r->emp_code, $r->name, $r->dept ?: '-', $r->pos ?: '-', (float) $r->basic, (float) $r->earnings, (float) $r->deductions, (float) $r->absent_deduction, (float) $r->net, ucfirst($r->status)];
            $t['basic'] += $r->basic; $t['earn'] += $r->earnings; $t['ded'] += $r->deductions; $t['abs'] += $r->absent_deduction; $t['net'] += $r->net;
        }

        return $this->renderReport($request, [
            'pretitle' => 'HR & Payroll', 'file' => 'salary-sheet-' . $month, 'title' => 'Salary sheet: ' . \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->format('F Y'),
            'filters' => [['name' => 'month', 'label' => 'Month', 'type' => 'month', 'default' => $month]],
            'sections' => [[
                'title' => 'Salary sheet',
                'columns' => [['#', 'int'], ['Code'], ['Name'], ['Department'], ['Position'], ['Basic', 'money'], ['Allowance', 'money'], ['Deduction', 'money'], ['Absent ded.', 'money'], ['Net salary', 'money'], ['Status']],
                'rows' => $rows,
                'total' => ['', '', 'Total', '', '', $t['basic'], $t['earn'], $t['ded'], $t['abs'], $t['net'], ''],
            ]],
            'note' => $data->isEmpty() ? 'Ei mashe payroll toiri kora nai. HR & Payroll → Payroll e Generate payroll chapo.' : null,
        ]);
    }

    public function salarySheetOld(Request $request)
    {
        $data = DB::table('payrolls')->groupBy('month')
            ->selectRaw("month, COUNT(*) as n, SUM(basic) as basic, SUM(deductions + absent_deduction) as ded, SUM(net) as net, COALESCE(SUM(status = 'paid'), 0) as paid")
            ->orderByDesc('month')->get();

        $rows = $data->map(fn ($r) => [
            [\Illuminate\Support\Carbon::createFromFormat('Y-m', $r->month)->format('F Y'), route('hr.salary-sheet', ['month' => $r->month])],
            (int) $r->n, (float) $r->basic, (float) $r->ded, (float) $r->net, (int) $r->paid . ' / ' . (int) $r->n,
        ])->all();

        return $this->renderReport($request, [
            'pretitle' => 'HR & Payroll', 'file' => 'salary-sheet-archive', 'title' => 'Salary sheet (old)',
            'sections' => [[
                'title' => 'Month wise summary (month e click korle sheet)',
                'columns' => [['Month'], ['Employees', 'int'], ['Basic', 'money'], ['Deduction', 'money'], ['Net salary', 'money'], ['Paid']],
                'rows' => $rows,
            ]],
        ]);
    }
}
