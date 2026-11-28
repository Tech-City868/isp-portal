<?php

namespace App\Http\Controllers;

use App\Services\Accounting;
use App\Services\PayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PayrollController extends Controller
{
    private function month($v): string
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $v) ? (string) $v : now()->format('Y-m');
    }

    public function index(Request $request)
    {
        $month = $this->month($request->query('month'));
        $rows = DB::table('payrolls as p')->join('employees as e', 'e.id', '=', 'p.employee_id')->leftJoin('departments as d', 'd.id', '=', 'e.department_id')
            ->where('p.month', $month)->orderBy('e.name')->get(['p.*', 'e.name', 'e.emp_code', 'd.name as dept']);

        $tiles = [
            'count' => $rows->count(), 'net' => (float) $rows->sum('net'),
            'paid' => (float) $rows->where('status', 'paid')->sum('net'), 'unpaid' => (float) $rows->where('status', 'unpaid')->sum('net'),
        ];

        return view('hr.payroll', compact('month', 'rows', 'tiles'));
    }

    public function generate(Request $request)
    {
        $d = $request->validate(['month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);
        [$created, $skipped] = PayrollService::generate($d['month'], $request->boolean('regen'));
        return redirect()->route('hr.payroll', ['month' => $d['month']])
            ->with('success', "Payroll {$d['month']}: {$created} ta toiri hoyeche, {$skipped} ta age-i ache/skip.");
    }

    public function pay(Request $request, int $id)
    {
        $d = $request->validate(['method' => ['required', Rule::in(Accounting::METHODS)]]);
        $month = DB::table('payrolls')->where('id', $id)->value('month');
        $ok = PayrollService::pay($id, $d['method'], auth()->user()->name);
        return redirect()->route('hr.payroll', ['month' => $month])->with($ok ? 'success' : 'error', $ok ? 'Salary paid. Expense entry toiri hoyeche.' : 'Age-i paid.');
    }

    public function payAll(Request $request)
    {
        $d = $request->validate(['month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'], 'method' => ['required', Rule::in(Accounting::METHODS)]]);
        $n = 0;
        foreach (DB::table('payrolls')->where('month', $d['month'])->where('status', 'unpaid')->pluck('id') as $id) {
            PayrollService::pay((int) $id, $d['method'], auth()->user()->name) && $n++;
        }
        return redirect()->route('hr.payroll', ['month' => $d['month']])->with('success', "{$n} ta salary paid.");
    }

    public function destroy(int $id)
    {
        $p = DB::table('payrolls')->where('id', $id)->first();
        $n = DB::table('payrolls')->where('id', $id)->where('status', 'unpaid')->delete();
        return redirect()->route('hr.payroll', ['month' => $p->month ?? null])->with($n ? 'success' : 'error', $n ? 'Delete hoyeche.' : 'Paid payroll delete kora jay na.');
    }

    public function payslips(Request $request)
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month')) ? $request->query('month') : null;
        $q = trim((string) $request->query('q', ''));

        $rows = DB::table('payrolls as p')->join('employees as e', 'e.id', '=', 'p.employee_id')
            ->when($month, fn ($x) => $x->where('p.month', $month))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('e.name', 'like', "%{$q}%")->orWhere('e.emp_code', 'like', "%{$q}%")))
            ->orderByDesc('p.month')->orderBy('e.name')->select('p.*', 'e.name', 'e.emp_code')->paginate(30)->withQueryString();

        return view('hr.payslips', compact('rows', 'month', 'q'));
    }

    public function payslip(int $id)
    {
        $p = DB::table('payrolls')->where('id', $id)->first();
        abort_unless($p, 404);
        $emp = DB::table('employees as e')->leftJoin('departments as d', 'd.id', '=', 'e.department_id')->leftJoin('positions as ps', 'ps.id', '=', 'e.position_id')
            ->where('e.id', $p->employee_id)->first(['e.*', 'd.name as dept', 'ps.name as pos']);
        $items = DB::table('payroll_items')->where('payroll_id', $id)->orderBy('type')->get();

        return view('hr.payslip_print', compact('p', 'emp', 'items'));
    }
}
