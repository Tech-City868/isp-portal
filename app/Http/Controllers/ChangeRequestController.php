<?php

namespace App\Http\Controllers;

use App\Models\ChangeRequest;
use App\Models\ClientSchedule;
use App\Services\ScheduleRunner;
use Illuminate\Http\Request;

class ChangeRequestController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'pending');
        $rows = ChangeRequest::with('customer.package', 'newPackage')
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return view('change_requests.index', compact('rows', 'status'));
    }

    public function approve(Request $request, ChangeRequest $changeRequest)
    {
        $data = $request->validate(['run_on' => ['nullable', 'date', 'after_or_equal:today']]);

        $claimed = ChangeRequest::where('id', $changeRequest->id)->where('status', 'pending')->update(['status' => 'processing']);
        if (! $claimed) {
            return back()->with('error', 'Ei request age-i process hoyeche.');
        }

        $run = ! empty($data['run_on']) ? $data['run_on'] : today()->toDateString();
        $s = ClientSchedule::create([
            'customer_id' => $changeRequest->customer_id,
            'action' => 'package',
            'package_id' => $changeRequest->new_package_id,
            'run_on' => $run,
            'status' => 'scheduled',
            'source' => 'request',
            'note' => "Change request #{$changeRequest->id}",
            'created_by' => auth()->user()->name,
        ]);

        $msg = "Approved. Package change {$run} te hobe (Scheduler e dekhabe).";
        if ($run <= today()->toDateString()) {
            ScheduleRunner::apply($s);
            $s->refresh();
            $msg = $s->status === 'done' ? 'Approved ar package change hoye geche.' : 'Approved kintu package change hoyni: ' . $s->result;
        }

        $changeRequest->update(['status' => 'approved', 'reviewed_by' => auth()->user()->name, 'reviewed_at' => now()]);

        return back()->with('success', $msg);
    }

    public function reject(Request $request, ChangeRequest $changeRequest)
    {
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:255']]);

        $n = ChangeRequest::where('id', $changeRequest->id)->where('status', 'pending')->update([
            'status' => 'rejected', 'admin_note' => ($data['admin_note'] ?? '') !== '' ? $data['admin_note'] : null,
            'reviewed_by' => auth()->user()->name, 'reviewed_at' => now(),
        ]);

        return back()->with($n ? 'success' : 'error', $n ? 'Rejected.' : 'Ei request age-i process hoyeche.');
    }
}
