<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ResignationController extends Controller
{
    public function index()
    {
        $rows = DB::table('resignations as r')->join('employees as e', 'e.id', '=', 'r.employee_id')->leftJoin('resign_rules as u', 'u.id', '=', 'r.rule_id')
            ->orderByDesc('r.id')->limit(100)->get(['r.*', 'e.name', 'e.emp_code', 'u.name as rule', 'u.notice_days']);
        $employees = DB::table('employees')->where('status', 'active')->orderBy('name')->get(['id', 'name', 'emp_code']);
        $rules = DB::table('resign_rules')->where('is_active', true)->orderBy('name')->get();

        return view('hr.resignations', compact('rows', 'employees', 'rules'));
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'rule_id' => ['nullable', 'exists:resign_rules,id'],
            'resign_date' => ['required', 'date'],
            'last_working_date' => ['nullable', 'date', 'after_or_equal:resign_date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if (DB::table('employees')->where('id', $d['employee_id'])->value('status') !== 'active') {
            return back()->with('error', 'Ei employee active na.')->withInput();
        }
        if (DB::table('resignations')->where('employee_id', $d['employee_id'])->where('status', 'pending')->exists()) {
            return back()->with('error', 'Ei employee er resignation age-i pending.')->withInput();
        }

        $notice = ! empty($d['rule_id']) ? (int) DB::table('resign_rules')->where('id', $d['rule_id'])->value('notice_days') : 0;
        $last = $d['last_working_date'] ?: Carbon::parse($d['resign_date'])->addDays($notice)->toDateString();

        DB::table('resignations')->insert([
            'employee_id' => $d['employee_id'], 'rule_id' => $d['rule_id'] ?: null, 'resign_date' => $d['resign_date'],
            'last_working_date' => $last, 'reason' => ($d['reason'] ?? '') !== '' ? $d['reason'] : null,
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('success', 'Resignation request add hoyeche. Last working date: ' . Carbon::parse($last)->format('d M Y'));
    }

    public function approve(int $id)
    {
        $by = auth()->user()->name;
        $r = DB::table('resignations')->where('id', $id)->where('status', 'pending')->first();
        if (! $r) {
            return back()->with('error', 'Ei request age-i process hoyeche.');
        }

        DB::transaction(function () use ($r, $id, $by) {
            DB::table('resignations')->where('id', $id)->update(['status' => 'approved', 'reviewed_by' => $by, 'updated_at' => now()]);
            DB::table('employees')->where('id', $r->employee_id)->update(['status' => 'resigned', 'resigned_on' => $r->last_working_date, 'updated_at' => now()]);
        });

        return back()->with('success', 'Approved. Employee ekhon Resigned (last working date porjonto payroll e ashbe).');
    }

    public function reject(int $id)
    {
        $n = DB::table('resignations')->where('id', $id)->where('status', 'pending')->update(['status' => 'rejected', 'reviewed_by' => auth()->user()->name, 'updated_at' => now()]);
        return back()->with($n ? 'success' : 'error', $n ? 'Rejected.' : 'Ei request age-i process hoyeche.');
    }

    public function rejoin()
    {
        $employees = DB::table('employees')->where('status', 'resigned')->orderBy('name')->get(['id', 'name', 'emp_code', 'resigned_on', 'basic_salary']);
        $rows = DB::table('employee_rejoins as r')->join('employees as e', 'e.id', '=', 'r.employee_id')->orderByDesc('r.id')->limit(100)->get(['r.*', 'e.name', 'e.emp_code']);
        return view('hr.rejoin', compact('employees', 'rows'));
    }

    public function rejoinStore(Request $request)
    {
        $d = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'rejoin_date' => ['required', 'date'],
            'basic_salary' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        if (DB::table('employees')->where('id', $d['employee_id'])->value('status') !== 'resigned') {
            return back()->with('error', 'Ei employee resigned na.')->withInput();
        }

        DB::transaction(function () use ($d) {
            $upd = ['status' => 'active', 'resigned_on' => null, 'updated_at' => now()];
            if (($d['basic_salary'] ?? '') !== '') {
                $upd['basic_salary'] = $d['basic_salary'];
            }
            DB::table('employees')->where('id', $d['employee_id'])->update($upd);
            DB::table('employee_rejoins')->insert([
                'employee_id' => $d['employee_id'], 'rejoin_date' => $d['rejoin_date'],
                'basic_salary' => ($d['basic_salary'] ?? '') !== '' ? $d['basic_salary'] : null,
                'note' => ($d['note'] ?? '') !== '' ? $d['note'] : null, 'created_by' => auth()->user()->name,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Employee rejoin hoyeche, ekhon Active.');
    }
}
