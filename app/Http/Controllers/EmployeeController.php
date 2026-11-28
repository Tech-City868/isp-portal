<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    private const FIELDS = ['name', 'phone', 'email', 'nid', 'address', 'department_id', 'position_id', 'joining_date', 'basic_salary', 'bank_info', 'note'];

    private function lists(): array
    {
        return [
            'departments' => DB::table('departments')->where('is_active', true)->orderBy('name')->get(),
            'positions' => DB::table('positions')->where('is_active', true)->orderBy('name')->get(),
            'payheads' => DB::table('payheads')->where('is_active', true)->orderBy('type')->orderBy('name')->get(),
        ];
    }

    private function rules(?int $id = null): array
    {
        return [
            'emp_code' => ['nullable', 'string', 'max:20', Rule::unique('employees', 'emp_code')->ignore($id)],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'nid' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'position_id' => ['nullable', 'exists:positions,id'],
            'joining_date' => ['required', 'date'],
            'basic_salary' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'bank_info' => ['nullable', 'string', 'max:200'],
            'note' => ['nullable', 'string', 'max:500'],
            'ph' => ['array'], 'ph.*.value' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ];
    }

    private function row(array $d): array
    {
        $row = [];
        foreach (self::FIELDS as $f) {
            $v = $d[$f] ?? null;
            $row[$f] = ($v === '' ? null : $v);
        }
        return $row;
    }

    private function syncPayheads(int $empId, array $ph): void
    {
        DB::table('employee_payheads')->where('employee_id', $empId)->delete();
        $valid = DB::table('payheads')->whereIn('id', array_map('intval', array_keys($ph)))->pluck('id')->all();
        foreach ($ph as $pid => $r) {
            if (empty($r['on']) || ! in_array((int) $pid, $valid, true)) {
                continue;
            }
            DB::table('employee_payheads')->insert([
                'employee_id' => $empId, 'payhead_id' => (int) $pid, 'value' => ($r['value'] ?? '') !== '' ? $r['value'] : null,
            ]);
        }
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $dept = $request->query('department');

        $employees = DB::table('employees as e')->leftJoin('departments as d', 'd.id', '=', 'e.department_id')->leftJoin('positions as p', 'p.id', '=', 'e.position_id')
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('e.name', 'like', "%{$q}%")->orWhere('e.phone', 'like', "%{$q}%")->orWhere('e.emp_code', 'like', "%{$q}%")))
            ->when(in_array($status, ['active', 'resigned'], true), fn ($x) => $x->where('e.status', $status))
            ->when(ctype_digit((string) $dept), fn ($x) => $x->where('e.department_id', (int) $dept))
            ->select('e.*', 'd.name as dept', 'p.name as pos')->orderBy('e.name')->paginate(25)->withQueryString();

        return view('hr.employees.index', array_merge($this->lists(), compact('employees', 'q', 'status', 'dept')));
    }

    public function create()
    {
        $emp = (object) ['id' => null, 'emp_code' => '', 'name' => '', 'phone' => '', 'email' => '', 'nid' => '', 'address' => '', 'department_id' => null,
            'position_id' => null, 'joining_date' => today()->toDateString(), 'basic_salary' => 0, 'bank_info' => '', 'note' => '', 'status' => 'active'];
        return view('hr.employees.form', array_merge($this->lists(), ['emp' => $emp, 'assigned' => collect()]));
    }

    public function store(Request $request)
    {
        $d = $request->validate($this->rules());

        DB::transaction(function () use ($d, $request) {
            $id = DB::table('employees')->insertGetId($this->row($d) + [
                'emp_code' => ($d['emp_code'] ?? '') !== '' ? $d['emp_code'] : null, 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
            ]);
            if (($d['emp_code'] ?? '') === '') {
                DB::table('employees')->where('id', $id)->update(['emp_code' => 'EMP-' . str_pad((string) $id, 3, '0', STR_PAD_LEFT)]);
            }
            $this->syncPayheads($id, $request->input('ph', []));
        });

        return redirect()->route('hr.employees.index')->with('success', 'Employee add hoyeche.');
    }

    public function edit(int $id)
    {
        $emp = DB::table('employees')->where('id', $id)->first();
        abort_unless($emp, 404);
        $assigned = DB::table('employee_payheads')->where('employee_id', $id)->pluck('value', 'payhead_id');
        return view('hr.employees.form', array_merge($this->lists(), compact('emp', 'assigned')));
    }

    public function update(Request $request, int $id)
    {
        abort_unless(DB::table('employees')->where('id', $id)->exists(), 404);
        $d = $request->validate($this->rules($id));

        DB::transaction(function () use ($d, $id, $request) {
            DB::table('employees')->where('id', $id)->update($this->row($d) + [
                'emp_code' => ($d['emp_code'] ?? '') !== '' ? $d['emp_code'] : DB::raw('emp_code'), 'updated_at' => now(),
            ]);
            $this->syncPayheads($id, $request->input('ph', []));
        });

        return redirect()->route('hr.employees.index')->with('success', 'Employee update hoyeche.');
    }
}
