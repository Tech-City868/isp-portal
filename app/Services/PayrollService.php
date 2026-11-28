<?php

namespace App\Services;

use App\Models\AccountCategory;
use App\Models\Expense;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    /** @return array{0:int,1:int} [toiri, skip] */
    public static function generate(string $month, bool $regen = false): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfDay();
        $end = $start->copy()->endOfMonth();
        $days = $start->daysInMonth;

        $employees = DB::table('employees')->where('joining_date', '<=', $end->toDateString())
            ->where(fn ($q) => $q->whereNull('resigned_on')->orWhere('resigned_on', '>=', $start->toDateString()))->get();

        $created = 0;
        $skipped = 0;

        foreach ($employees as $e) {
            $existing = DB::table('payrolls')->where('employee_id', $e->id)->where('month', $month)->first();
            if ($existing) {
                if (! $regen || $existing->status === 'paid') {
                    $skipped++;
                    continue;
                }
                DB::table('payrolls')->where('id', $existing->id)->delete();
            }

            DB::transaction(function () use ($e, $month, $start, $end, $days) {
                $basic = (float) $e->basic_salary;
                $heads = DB::table('employee_payheads as ep')->join('payheads as p', 'p.id', '=', 'ep.payhead_id')
                    ->where('ep.employee_id', $e->id)->where('p.is_active', true)->get(['p.name', 'p.type', 'p.calc', 'p.value as dv', 'ep.value as ev']);

                $items = [];
                $earn = 0.0;
                $ded = 0.0;
                foreach ($heads as $h) {
                    $v = (float) ($h->ev ?? $h->dv);
                    $amt = $h->calc === 'percent' ? round($basic * $v / 100, 2) : round($v, 2);
                    if ($amt <= 0) {
                        continue;
                    }
                    $items[] = ['name' => $h->name, 'type' => $h->type, 'amount' => $amt];
                    $h->type === 'earning' ? $earn += $amt : $ded += $amt;
                }

                $absent = DB::table('attendances')->where('employee_id', $e->id)->where('status', 'absent')
                    ->whereBetween('att_date', [$start->toDateString(), $end->toDateString()])->count();

                // Unpaid leave (approved) ei mashe koyodin
                $unpaid = 0;
                $apps = DB::table('leave_applications as a')->join('leave_types as t', 't.id', '=', 'a.leave_type_id')
                    ->where('a.employee_id', $e->id)->where('a.status', 'approved')->where('t.is_paid', false)
                    ->where('a.from_date', '<=', $end->toDateString())->where('a.to_date', '>=', $start->toDateString())
                    ->get(['a.from_date', 'a.to_date']);
                foreach ($apps as $a) {
                    $f = Carbon::parse($a->from_date);
                    $t = Carbon::parse($a->to_date);
                    $s = $f->greaterThan($start) ? $f : $start->copy();
                    $en = $t->lessThan($end) ? $t : $end->copy();
                    $unpaid += $s->diffInDays($en) + 1;
                }

                $absDed = round($basic / $days * $absent, 2);
                $leaveDed = round($basic / $days * $unpaid, 2);
                $net = max(0, round($basic + $earn - $ded - $absDed - $leaveDed, 2));

                $pid = DB::table('payrolls')->insertGetId([
                    'employee_id' => $e->id, 'month' => $month, 'basic' => $basic, 'earnings' => $earn, 'deductions' => $ded,
                    'absent_days' => $absent + $unpaid, 'absent_deduction' => $absDed + $leaveDed, 'net' => $net, 'status' => 'unpaid',
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                if ($absDed > 0) {
                    $items[] = ['name' => "Absent ({$absent} din)", 'type' => 'deduction', 'amount' => $absDed];
                }
                if ($leaveDed > 0) {
                    $items[] = ['name' => "Unpaid leave ({$unpaid} din)", 'type' => 'deduction', 'amount' => $leaveDed];
                }
                foreach ($items as $it) {
                    DB::table('payroll_items')->insert($it + ['payroll_id' => $pid]);
                }
            });
            $created++;
        }

        return [$created, $skipped];
    }

    public static function pay(int $id, string $method, string $by): bool
    {
        $done = DB::transaction(function () use ($id, $method, $by) {
            $p = DB::table('payrolls')->where('id', $id)->lockForUpdate()->first();
            if (! $p || $p->status === 'paid') {
                return false;
            }
            $emp = DB::table('employees')->where('id', $p->employee_id)->first();

            $expenseId = null;
            if ((float) $p->net > 0) {
                $cat = AccountCategory::firstOrCreate(['type' => 'expense', 'name' => 'Salary'], ['is_active' => true]);
                $expenseId = Expense::create([
                    'expense_date' => today()->toDateString(), 'category_id' => $cat->id, 'amount' => $p->net, 'method' => $method,
                    'paid_to' => $emp->name ?? null, 'reference' => 'PAYROLL-' . $p->id, 'note' => 'Salary ' . $p->month, 'created_by' => $by,
                ])->id;
            }

            DB::table('payrolls')->where('id', $id)->update([
                'status' => 'paid', 'paid_at' => now(), 'method' => $method, 'paid_by' => $by, 'expense_id' => $expenseId, 'updated_at' => now(),
            ]);
            return true;
        });

        Cache::forget('dash_finance_cards');
        return $done;
    }
}
