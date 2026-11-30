<?php

namespace App\Http\Controllers;

use App\Models\FundRequest;
use App\Models\Reseller;
use App\Models\ResellerTopup;
use App\Models\ResellerTransaction;
use App\Services\Bkash;
use App\Services\Sms;
use App\Services\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class ResellerFundController extends Controller
{
    private function me(Request $request): Reseller
    {
        return $request->attributes->get('reseller');
    }

    public function index(Request $request)
    {
        $reseller = $this->me($request);
        $requests = FundRequest::where('reseller_id', $reseller->id)->orderByDesc('id')->limit(10)->get();
        $topups = ResellerTopup::where('reseller_id', $reseller->id)->orderByDesc('id')->limit(10)->get();
        $bkashMock = Bkash::isMock();
        $pay = array_filter(config('isp.pay'));

        return view('reseller.fund', compact('reseller', 'requests', 'topups', 'bkashMock', 'pay'));
    }

    public function payBkash(Request $request)
    {
        $reseller = $this->me($request);
        if ($reseller->online_fund_blocked) {
            return back()->with('error', 'Tomar online fund recharge bondho kora ache. Admin er sathe jogajog koro.');
        }
        if (! \App\Services\Gateways::available('bkash', 'reseller')) {
            return back()->with('error', 'bKash payment ekhon bondho ache.');
        }
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:50', 'max:100000']]);

        $op = ResellerTopup::create([
            'reseller_id' => $reseller->id,
            'gateway' => 'bkash',
            'amount' => round((float) $data['amount'], 2),
            'status' => 'initiated',
        ]);
        $op->update(['merchant_invoice' => 'RT-' . $op->id]);

        try {
            $res = Bkash::create($op, (string) $reseller->phone, 'reseller.bkash.callback', 'reseller.bkash.mock');
        } catch (\Throwable $e) {
            report($e);
            $op->update(['status' => 'failed', 'response' => mb_substr($e->getMessage(), 0, 1000)]);
            return back()->with('error', 'bKash er sathe connect kora jayni. Kichukkhon pore abar try koro.');
        }

        if (($res['statusCode'] ?? '') !== '0000' || empty($res['bkashURL']) || empty($res['paymentID'])) {
            $op->update(['status' => 'failed', 'response' => mb_substr(json_encode($res), 0, 1000)]);
            return back()->with('error', 'bKash payment shuru kora jayni.');
        }

        $op->update(['payment_id' => $res['paymentID']]);
        return redirect()->away($res['bkashURL']);
    }

    public function callback(Request $request)
    {
        $paymentId = (string) $request->query('paymentID', '');
        $status = strtolower((string) $request->query('status', ''));
        $op = $paymentId !== '' ? ResellerTopup::where('payment_id', $paymentId)->first() : null;

        if (! $op) {
            return redirect()->route('reseller.login')->withErrors(['login' => 'Payment paoa jayni.']);
        }

        $back = $request->session()->get('reseller_id') == $op->reseller_id
            ? redirect()->route('reseller.fund')
            : redirect()->route('reseller.login');

        if ($op->status === 'completed') {
            return $back->with('success', 'Fund age-i add hoyeche.');
        }

        if ($status !== 'success') {
            ResellerTopup::where('id', $op->id)->where('status', 'initiated')
                ->update(['status' => $status === 'cancel' ? 'cancelled' : 'failed']);
            return $back->with('error', 'Payment sofol hoyni ba cancel kora hoyeche.');
        }

        $claimed = ResellerTopup::where('id', $op->id)->where('status', 'initiated')->update(['status' => 'processing']);
        if (! $claimed) {
            return $back->with('error', 'Payment process hocche ba shesh hoyeche. Kichukkhon pore dekho.');
        }

        try {
            $res = Bkash::execute($op);
        } catch (\Throwable $e) {
            report($e);
            $op->update(['status' => 'check', 'response' => mb_substr($e->getMessage(), 0, 1000)]);
            return $back->with('error', 'Payment confirm kora jayni. Taka kete thakle admin er sathe jogajog koro.');
        }

        $ok = ($res['statusCode'] ?? '') === '0000'
            && ($res['transactionStatus'] ?? '') === 'Completed'
            && ! empty($res['trxID'])
            && abs((float) ($res['amount'] ?? 0) - (float) $op->amount) < 0.01
            && ($res['merchantInvoiceNumber'] ?? '') === $op->merchant_invoice;

        if (! $ok) {
            $op->update(['status' => 'failed', 'response' => mb_substr(json_encode($res), 0, 1000)]);
            return $back->with('error', 'Payment verify kora jayni.');
        }

        try {
            $txn = Wallet::credit(
                $op->reseller_id, (float) $op->amount, 'bkash', $res['trxID'],
                'bKash auto top-up' . (Bkash::isMock() ? ' (TEST / mock)' : ''), 'bKash (online)'
            );
        } catch (\RuntimeException $e) {
            $op->update(['status' => 'check', 'trx_id' => $res['trxID'], 'response' => mb_substr(json_encode($res), 0, 1000)]);
            return $back->with('error', 'Payment hoyeche kintu balance e jug kora jayni (' . $e->getMessage() . '). Admin er sathe jogajog koro.');
        }

        $op->update(['status' => 'completed', 'trx_id' => $res['trxID'], 'response' => mb_substr(json_encode($res), 0, 1000)]);

        try {
            $reseller = Reseller::find($op->reseller_id);
            Sms::send($reseller->phone, sprintf('Fund added via bKash: Tk %s. New balance: Tk %s. - %s',
                number_format((float) $op->amount), number_format($txn->balance_after), config('sms.company')), 'wallet');
        } catch (\Throwable $e) {
            report($e);
        }

        return $back->with('success', 'Fund add hoyeche. TrxID: ' . $res['trxID'] . ' · Notun balance: ৳ ' . number_format($txn->balance_after, 2));
    }

    // Shudhu mock mode e: nokol bKash page
    public function mock(Request $request)
    {
        abort_unless(Bkash::isMock() && app()->environment('local'), 404);
        $op = ResellerTopup::where('payment_id', (string) $request->query('paymentID'))->firstOrFail();
        return view('reseller.bkash-mock', compact('op'));
    }

    public function requestFund(Request $request)
    {
        $reseller = $this->me($request);
        $data = $request->validate([
            'method' => ['required', Rule::in(['bkash', 'nagad', 'rocket', 'bank'])],
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'trx_id' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9_-]+$/'],
            'sender_number' => ['nullable', 'string', 'max:20'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $trx = strtoupper($data['trx_id']);

        $dup = FundRequest::where('method', $data['method'])->where('trx_id', $trx)->where('status', '!=', 'rejected')->exists()
            || ResellerTransaction::where('method', $data['method'])->where('reference', $trx)->exists();
        if ($dup) {
            return back()->withErrors(['trx_id' => 'Ei TrxID age-i submit kora hoyeche.'])->withInput();
        }

        FundRequest::create([
            'reseller_id' => $reseller->id,
            'method' => $data['method'],
            'amount' => round((float) $data['amount'], 2),
            'trx_id' => $trx,
            'sender_number' => ($data['sender_number'] ?? '') !== '' ? $data['sender_number'] : null,
            'note' => ($data['note'] ?? '') !== '' ? $data['note'] : null,
            'status' => 'pending',
        ]);
        Cache::forget('pending_fund_requests');

        return back()->with('success', 'Request pathano hoyeche. Admin check kore approve korle balance e jug hobe.');
    }
}
