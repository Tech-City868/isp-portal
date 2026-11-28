<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    private function date($v): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? (string) $v : today()->toDateString();
    }

    public function index(Request $request)
    {
        $date = $this->date($request->query('date'));

        $emps = DB::table('employees as e')->leftJoin('departments as d', 'd.id', '=', 'e.department_id')
            ->where('e.joining_date', '<=', $date)->where(fn ($q) => $q->whereNull('e.resigned_on')->orWhere('e.resigned_on', '>=', $date))
            ->orderBy('e.name')->get(['e.id', 'e.name', 'e.emp_code', 'd.name as dept']);
        $att = DB::table('attendances')->where('att_date', $date)->get()->keyBy('employee_id');

        $ms = Carbon::parse($date)->startOfMonth()->toDateString();
        $me = Carbon::parse($date)->endOfMonth()->toDateString();
        $sum = DB::table('attendances')->whereBetween('att_date', [$ms, $me])
            ->selectRaw("employee_id, COALESCE(SUM(status = 'present'), 0) as p, COALESCE(SUM(status = 'absent'), 0) as a, COALESCE(SUM(status = 'late'), 0) as l, COALESCE(SUM(status = 'leave'), 0) as v")
            ->groupBy('employee_id')->get()->keyBy('employee_id');

        return view('hr.attendance', compact('date', 'emps', 'att', 'sum'));
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'rows' => ['required', 'array'],
            'rows.*.status' => ['required', Rule::in(['present', 'absent', 'late', 'leave'])],
            'rows.*.in_time' => ['nullable', 'date_format:H:i'],
            'rows.*.out_time' => ['nullable', 'date_format:H:i'],
            'rows.*.note' => ['nullable', 'string', 'max:200'],
        ]);

        $ids = DB::table('employees')->whereIn('id', array_map('intval', array_keys($d['rows'])))->pluck('id')->all();
        foreach ($d['rows'] as $id => $r) {
            if (! in_array((int) $id, $ids, true)) {
                continue;
            }
            DB::table('attendances')->updateOrInsert(
                ['employee_id' => (int) $id, 'att_date' => $d['date']],
                ['status' => $r['status'], 'in_time' => ($r['in_time'] ?? '') ?: null, 'out_time' => ($r['out_time'] ?? '') ?: null,
                 'note' => ($r['note'] ?? '') ?: null, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        return redirect()->route('hr.attendance', ['date' => $d['date']])->with('success', 'Attendance save hoyeche.');
    }
}
