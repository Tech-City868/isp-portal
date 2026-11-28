<?php

namespace App\Http\Controllers;

use App\Services\Sms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    private const PRIORITY = ['low', 'normal', 'high', 'urgent'];
    private const STATUS = ['todo' => 'To do', 'in_progress' => 'In progress', 'done' => 'Done', 'cancelled' => 'Cancelled'];

    private function employees()
    {
        return DB::table('employees')->where('status', 'active')->orderBy('name')->get(['id', 'name', 'phone']);
    }

    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'open');
        $emp = ctype_digit((string) $request->query('employee')) ? (int) $request->query('employee') : null;
        $pri = in_array($request->query('priority'), self::PRIORITY, true) ? $request->query('priority') : null;
        $q = trim((string) $request->query('q', ''));
        $today = today()->toDateString();

        $tasks = DB::table('tasks as t')->leftJoin('employees as e', 'e.id', '=', 't.employee_id')
            ->when($status === 'open', fn ($x) => $x->whereIn('t.status', ['todo', 'in_progress']))
            ->when(isset(self::STATUS[$status]), fn ($x) => $x->where('t.status', $status))
            ->when($emp, fn ($x) => $x->where('t.employee_id', $emp))->when($pri, fn ($x) => $x->where('t.priority', $pri))
            ->when($q !== '', fn ($x) => $x->where('t.title', 'like', "%{$q}%"))
            ->when($request->query('overdue') === '1', fn ($x) => $x->whereIn('t.status', ['todo', 'in_progress'])->where('t.due_date', '<', $today))
            ->orderByRaw("FIELD(t.priority, 'urgent', 'high', 'normal', 'low')")->orderByRaw('t.due_date IS NULL')->orderBy('t.due_date')
            ->select('t.*', 'e.name as assignee')->paginate(25)->withQueryString();

        $c = DB::table('tasks')->selectRaw(
            "COALESCE(SUM(status = 'todo'), 0) as todo, COALESCE(SUM(status = 'in_progress'), 0) as prog,
             COALESCE(SUM(status IN ('todo', 'in_progress') AND due_date < ?), 0) as overdue,
             COALESCE(SUM(status = 'done' AND completed_at >= ?), 0) as done_m",
            [$today, now()->startOfMonth()->toDateTimeString()]
        )->first();

        return view('tasks.index', ['tasks' => $tasks, 'c' => $c, 'employees' => $this->employees(), 'status' => $status, 'emp' => $emp, 'pri' => $pri, 'q' => $q, 'statuses' => self::STATUS]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'title' => ['required', 'string', 'max:200'], 'description' => ['nullable', 'string', 'max:3000'],
            'priority' => ['required', Rule::in(self::PRIORITY)], 'due_date' => ['nullable', 'date'],
            'employee_id' => ['nullable', 'exists:employees,id'],
        ]);

        $id = DB::table('tasks')->insertGetId([
            'title' => $d['title'], 'description' => ($d['description'] ?? '') !== '' ? $d['description'] : null, 'priority' => $d['priority'],
            'status' => 'todo', 'due_date' => $d['due_date'] ?? null, 'employee_id' => $d['employee_id'] ?: null,
            'created_by' => auth()->user()->name, 'created_at' => now(), 'updated_at' => now(),
        ]);

        if ($request->boolean('notify') && ! empty($d['employee_id'])) {
            $phone = DB::table('employees')->where('id', $d['employee_id'])->value('phone');
            try {
                Sms::send((string) $phone, 'New task: ' . $d['title'] . (! empty($d['due_date']) ? ' (due ' . $d['due_date'] . ')' : '') . ' - ' . config('sms.company'), 'task');
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('tasks.show', $id)->with('success', 'Task add hoyeche.');
    }

    public function show(int $id)
    {
        $task = DB::table('tasks as t')->leftJoin('employees as e', 'e.id', '=', 't.employee_id')->where('t.id', $id)->first(['t.*', 'e.name as assignee']);
        abort_unless($task, 404);
        $comments = DB::table('task_comments')->where('task_id', $id)->orderBy('id')->get();

        return view('tasks.show', ['task' => $task, 'comments' => $comments, 'employees' => $this->employees(), 'statuses' => self::STATUS]);
    }

    public function update(Request $request, int $id)
    {
        $d = $request->validate([
            'title' => ['required', 'string', 'max:200'], 'description' => ['nullable', 'string', 'max:3000'],
            'priority' => ['required', Rule::in(self::PRIORITY)], 'status' => ['required', Rule::in(array_keys(self::STATUS))],
            'due_date' => ['nullable', 'date'], 'employee_id' => ['nullable', 'exists:employees,id'],
        ]);
        $old = DB::table('tasks')->where('id', $id)->value('completed_at');

        DB::table('tasks')->where('id', $id)->update([
            'title' => $d['title'], 'description' => ($d['description'] ?? '') !== '' ? $d['description'] : null, 'priority' => $d['priority'],
            'status' => $d['status'], 'due_date' => $d['due_date'] ?? null, 'employee_id' => $d['employee_id'] ?: null,
            'completed_at' => $d['status'] === 'done' ? ($old ?: now()) : null, 'updated_at' => now(),
        ]);

        return back()->with('success', 'Task update hoyeche.');
    }

    public function status(Request $request, int $id)
    {
        $d = $request->validate(['status' => ['required', Rule::in(array_keys(self::STATUS))]]);
        $old = DB::table('tasks')->where('id', $id)->value('completed_at');
        DB::table('tasks')->where('id', $id)->update(['status' => $d['status'], 'completed_at' => $d['status'] === 'done' ? ($old ?: now()) : null, 'updated_at' => now()]);
        return back()->with('success', 'Status bodlano hoyeche.');
    }

    public function comment(Request $request, int $id)
    {
        $d = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        abort_unless(DB::table('tasks')->where('id', $id)->exists(), 404);
        DB::table('task_comments')->insert(['task_id' => $id, 'author' => auth()->user()->name, 'body' => $d['body'], 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('success', 'Comment add hoyeche.');
    }

    public function destroy(int $id)
    {
        DB::table('tasks')->where('id', $id)->delete();
        return redirect()->route('tasks.index')->with('success', 'Task delete hoyeche.');
    }
}
