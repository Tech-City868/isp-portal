<?php

namespace App\Http\Controllers;

use App\Models\ClientSchedule;
use App\Models\Customer;
use App\Models\Package;
use App\Services\ScheduleRunner;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'scheduled');
        $rows = ClientSchedule::with('customer', 'package')
            ->when(in_array($status, ['scheduled', 'done', 'failed', 'cancelled'], true), fn ($q) => $q->where('status', $status))
            ->orderBy('run_on')->orderBy('id')->paginate(25)->withQueryString();
        $packages = Package::orderBy('price')->get(['id', 'name']);

        return view('schedules.index', compact('rows', 'status', 'packages'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'client' => ['required', 'string', 'max:64'],
            'action' => ['required', Rule::in(['package', 'suspend', 'activate', 'left'])],
            'package_id' => ['nullable', 'required_if:action,package', 'exists:packages,id'],
            'run_on' => ['required', 'date', 'after_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $customer = Customer::where('pppoe_username', $data['client'])->orWhere('customer_code', $data['client'])->first();
        if (! $customer) {
            return back()->withErrors(['client' => 'Ei PPPoE ID / code er kono client paoa jayni.'])->withInput();
        }

        $s = ClientSchedule::create([
            'customer_id' => $customer->id,
            'action' => $data['action'],
            'package_id' => $data['action'] === 'package' ? $data['package_id'] : null,
            'run_on' => $data['run_on'],
            'status' => 'scheduled',
            'source' => 'admin',
            'note' => ($data['note'] ?? '') !== '' ? $data['note'] : null,
            'created_by' => auth()->user()->name,
        ]);

        if ($data['run_on'] <= today()->toDateString()) {
            ScheduleRunner::apply($s);
            $s->refresh();
            return back()->with($s->status === 'done' ? 'success' : 'error', $s->status === 'done' ? 'Ekhon-i apply hoyeche: ' . $s->result : 'Apply hoyni: ' . $s->result);
        }

        return back()->with('success', "Schedule kora hoyeche ({$data['run_on']}).");
    }

    public function cancel(ClientSchedule $schedule)
    {
        $n = ClientSchedule::where('id', $schedule->id)->where('status', 'scheduled')->update(['status' => 'cancelled']);
        return back()->with($n ? 'success' : 'error', $n ? 'Cancel hoyeche.' : 'Ei schedule ar cancel kora jabe na.');
    }
}
