<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersReports;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LeaveController extends Controller
{
    use RendersReports;

    private function used(int $emp, int $type, int $year): float
    {
        return (float) DB::table('leave_applications')->where('employee_id', $emp)->where('leave_type_id', $type)
            ->where('status', 'approved')->whereYear('from_date', $year)->sum('days');
    }

    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected'], true) ? $request->query('status') : null;
        $emp = ctype_digit((string) $request->query('employee')) ? (int) $request->query('employee') : null;

        $rows = DB::table('leave_applications as a')->join('employees as e', 'e.id', '=', 'a.employee_id')->join('leave_types as t', 't.id', '=', 'a.leave_type_id')
            ->when($status, fn ($q) => $q->where('a.status', $status))->when($emp, fn ($q) => $q->where('a.employee_id', $emp))
            ->orderByRaw("FIELD(a.status, 'pending', 'approved', 'rejected')")->orderByDesc('a.id')
            ->select('a.*', 'e.name', 'e.emp_code', 't.name as type', 't.is_paid')->paginate(25)->withQueryString();

        return view('leave.applications', [
            'rows' => $rows, 'status' => $status, 'emp' => $emp,
            'employees' => DB::table('employees')->where('status', 'active')->orderBy('name')->get(['id', 'name', 'emp_code']),
            'types' => DB::table('leave_types')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $from = Carbon::parse($d['from_date']);
        $to = Carbon::parse($d['to_date']);
        $days = $from->diffInDays($to) + 1;
        if ($days > 60) {
            return back()->withErrors(['to_date' => 'Ekbare max 60 din.'])->withInput();
        }

        $overlap = DB::table('leave_applications')->where('employee_id', $d['employee_id'])->whereIn('status', ['pending', 'approved'])
            ->where('from_date', '<=', $to->toDateString())->where('to_date', '>=', $from->toDateString())->exists();
        if ($overlap) {
            return back()->withErrors(['from_date' => 'Ei date range e age-i leave ache.'])->withInput();
        }

        $type = DB::table('leave_types')->find($d['leave_type_id']);
        if ((float) $type->days_per_year > 0 && ! $request->boolean('override')) {
            $left = (float) $type->days_per_year - $this->used((int) $d['employee_id'], (int) $type->id, (int) $from->year);
            if ($days > $left) {
                return back()->withErrors(['leave_type_id' => "Balance kom: {$type->name} e baki " . max(0, $left) . " din, chaiche {$days} din. (Override tick dile hobe)"])->withInput();
            }
        }

        DB::table('leave_applications')->insert([
            'employee_id' => $d['employee_id'], 'leave_type_id' => $d['leave_type_id'], 'from_date' => $from->toDateString(), 'to_date' => $to->toDateString(),
            'days' => $days, 'reason' => ($d['reason'] ?? '') !== '' ? $d['reason'] : null, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('success', "Leave application add hoyeche ({$days} din).");
    }

    public function approve(int $id)
    {
        $a = DB::table('leave_applications')->where('id', $id)->where('status', 'pending')->first();
        if (! $a) {
            return back()->with('error', 'Ei application age-i process hoyeche.');
        }
        $type = DB::table('leave_types')->where('id', $a->leave_type_id)->value('name');

        DB::transaction(function () use ($a, $id, $type) {
            DB::table('leave_applications')->where('id', $id)->update(['status' => 'approved', 'reviewed_by' => auth()->user()->name, 'updated_at' => now()]);
            for ($d = Carbon::parse($a->from_date); $d->lte(Carbon::parse($a->to_date)); $d->addDay()) {
                DB::table('attendances')->updateOrInsert(
                    ['employee_id' => $a->employee_id, 'att_date' => $d->toDateString()],
                    ['status' => 'leave', 'note' => 'Leave: ' . $type, 'updated_at' => now(), 'created_at' => now()]
                );
            }
        });

        return back()->with('success', 'Approved. Attendance e "Leave" mark hoyeche.');
    }

    public function reject(Request $request, int $id)
    {
        $d = $request->validate(['admin_note' => ['nullable', 'string', 'max:255']]);
        $n = DB::table('leave_applications')->where('id', $id)->where('status', 'pending')->update([
            'status' => 'rejected', 'reviewed_by' => auth()->user()->name, 'admin_note' => ($d['admin_note'] ?? '') !== '' ? $d['admin_note'] : null, 'updated_at' => now(),
        ]);
        return back()->with($n ? 'success' : 'error', $n ? 'Rejected.' : 'Ei application age-i process hoyeche.');
    }

    public function destroy(int $id)
    {
        $n = DB::table('leave_applications')->where('id', $id)->whereIn('status', ['pending', 'rejected'])->delete();
        return back()->with($n ? 'success' : 'error', $n ? 'Delete hoyeche.' : 'Approved leave delete kora jay na.');
    }

    public function balance(Request $request)
    {
        $year = (int) $request->query('year', now()->year);
        $year = ($year >= 2000 && $year <= 2100) ? $year : (int) now()->year;

        $types = DB::table('leave_types')->where('is_active', true)->orderBy('name')->get();
        $emps = DB::table('employees')->where('status', 'active')->orderBy('name')->get(['id', 'name', 'emp_code']);
        $used = DB::table('leave_applications')->where('status', 'approved')->whereYear('from_date', $year)
            ->groupBy('employee_id', 'leave_type_id')->selectRaw('employee_id, leave_type_id, SUM(days) as d')->get()
            ->mapWithKeys(fn ($r) => [$r->employee_id . '-' . $r->leave_type_id => (float) $r->d]);

        $cols = [['Code'], ['Employee']];
        foreach ($types as $t) {
            $cols[] = [$t->name . ($t->is_paid ? '' : ' (unpaid)') . ': used / total'];
        }
        $rows = [];
        foreach ($emps as $e) {
            $row = [$e->emp_code, $e->name];
            foreach ($types as $t) {
                $row[] = ($used[$e->id . '-' . $t->id] ?? 0) . ' / ' . (float) $t->days_per_year;
            }
            $rows[] = $row;
        }

        return $this->renderReport($request, [
            'pretitle' => 'Leave management', 'file' => 'leave-balance-' . $year, 'title' => 'Leave balance ' . $year,
            'filters' => [['name' => 'year', 'label' => 'Year', 'type' => 'number', 'default' => $year]],
            'sections' => [['title' => 'Employee wise (approved leave)', 'columns' => $cols, 'rows' => $rows]],
            'note' => 'Din gona calendar din e (shukrobar/chuti alada na). Unpaid leave payroll e salary theke kata hoy.',
        ]);
    }
}
