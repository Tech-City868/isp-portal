<?php

namespace App\Http\Controllers;

use App\Models\OnlinePayment;
use App\Services\Bkash;
use App\Services\PaymentRecorder;
use Illuminate\Http\Request;

class BkashController extends Controller
{
    public function pay(Request $request, int $invoice)
    {
        $customer = $request->attributes->get('customer');
        if (! \App\Services\Gateways::available('bkash', 'customer')) {
            return back()->with('error', 'bKash payment ekhon bondho ache.');
        }
        $inv = $customer->invoices()->findOrFail($invoice);
        $due = round((float) $inv->amount - (float) $inv->paid_amount, 2);

        if ($due < 1) {
            return back()->with('error', 'Ei bill age-i paid.');
        }

        $op = OnlinePayment::create([
            'customer_id' => $customer->id,
            'invoice_id' => $inv->id,
            'gateway' => 'bkash',
            'amount' => $due,
            'status' => 'initiated',
        ]);
        $op->update(['merchant_invoice' => $inv->invoice_no . '-' . $op->id]);

        try {
            $res = Bkash::create($op, (string) $customer->phone);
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
        $op = $paymentId !== '' ? OnlinePayment::where('payment_id', $paymentId)->first() : null;

        if (! $op) {
            return redirect()->route('my.login')->withErrors(['login' => 'Payment paoa jayni.']);
        }

        $back = ($op->source ?? 'web') === 'app'
            ? redirect()->to(\Illuminate\Support\Facades\URL::temporarySignedRoute('app.pay.result', now()->addMinutes(30), ['op' => $op->id]))
            : ($request->session()->get('customer_id') == $op->customer_id ? redirect()->route('my.invoice', $op->invoice_id) : redirect()->route('my.login'));

        if ($op->status === 'completed') {
            return $back->with('success', 'Payment age-i receive hoyeche.');
        }

        if ($status !== 'success') {
            OnlinePayment::where('id', $op->id)->where('status', 'initiated')
                ->update(['status' => $status === 'cancel' ? 'cancelled' : 'failed']);
            return $back->with('error', 'Payment sofol hoyni ba cancel kora hoyeche.');
        }

        // Ek-i payment duibar process hoyar ageyi block
        $claimed = OnlinePayment::where('id', $op->id)->where('status', 'initiated')->update(['status' => 'processing']);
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

        PaymentRecorder::record($op->invoice, (float) $op->amount, 'bkash', $res['trxID'], 'bKash (online)');
        $op->update(['status' => 'completed', 'trx_id' => $res['trxID'], 'response' => mb_substr(json_encode($res), 0, 1000)]);

        return $back->with('success', 'Payment sofol hoyeche. TrxID: ' . $res['trxID']);
    }

    // Shudhu mock mode e: nokol bKash page
    public function mock(Request $request)
    {
        abort_unless(Bkash::isMock() && app()->environment('local'), 404);
        $op = OnlinePayment::where('payment_id', (string) $request->query('paymentID'))->firstOrFail();
        return view('portal.bkash-mock', compact('op'));
    }
}
