<?php

namespace App\Http\Controllers;

use App\Models\FundRequest;
use App\Services\Sms;
use App\Services\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class FundRequestController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'pending');
        $rows = FundRequest::with('reseller')
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return view('fund_requests.index', compact('rows', 'status'));
    }

    public function approve(FundRequest $fundRequest)
    {
        $claimed = FundRequest::where('id', $fundRequest->id)->where('status', 'pending')->update(['status' => 'processing']);
        if (! $claimed) {
            return back()->withErrors(['fund' => 'Ei request age-i process hoyeche.']);
        }

        $by = auth()->user()->name;

        try {
            $txn = Wallet::credit(
                $fundRequest->reseller_id, (float) $fundRequest->amount, $fundRequest->method,
                $fundRequest->trx_id, "Fund request #{$fundRequest->id} approved", $by
            );
        } catch (\RuntimeException $e) {
            FundRequest::where('id', $fundRequest->id)->update(['status' => 'pending']);
            return back()->withErrors(['fund' => $e->getMessage()]);
        }

        $fundRequest->update(['status' => 'approved', 'reviewed_by' => $by, 'reviewed_at' => now()]);
        Cache::forget('pending_fund_requests');

        try {
            Sms::send($fundRequest->reseller->phone, sprintf('Fund added: Tk %s. New balance: Tk %s. - %s',
                number_format((float) $fundRequest->amount), number_format($txn->balance_after), config('sms.company')), 'wallet');
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Approved. Reseller er notun balance: ৳ ' . number_format($txn->balance_after, 2));
    }

    public function reject(Request $request, FundRequest $fundRequest)
    {
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:255']]);

        $n = FundRequest::where('id', $fundRequest->id)->where('status', 'pending')->update([
            'status' => 'rejected',
            'admin_note' => ($data['admin_note'] ?? '') !== '' ? $data['admin_note'] : null,
            'reviewed_by' => auth()->user()->name,
            'reviewed_at' => now(),
        ]);
        Cache::forget('pending_fund_requests');

        return back()->with($n ? 'success' : 'error', $n ? 'Rejected.' : 'Ei request age-i process hoyeche.');
    }
}
