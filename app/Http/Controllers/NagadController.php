<?php

namespace App\Http\Controllers;

use App\Models\OnlinePayment;
use App\Models\Reseller;
use App\Models\ResellerTopup;
use App\Services\Gateways;
use App\Services\Nagad;
use App\Services\PaymentRecorder;
use App\Services\Sms;
use App\Services\Wallet;
use Illuminate\Http\Request;

class NagadController extends Controller
{
    /** @return array{0:bool,1:?string,2:array} */
    private function check(string $ref, string $order, float $amount, string $ip): array
    {
        $res = Nagad::verify($ref, $ip);
        $ok = strtolower((string) ($res['status'] ?? '')) === 'success'
            && ($res['orderId'] ?? '') === $order
            && abs((float) ($res['amount'] ?? 0) - $amount) < 0.01
            && ! empty($res['issuerPaymentRefNo']);

        return [$ok, $res['issuerPaymentRefNo'] ?? null, $res];
    }

    // ---------------- Customer ----------------
    public function payCustomer(Request $request, int $invoice)
    {
        $customer = $request->attributes->get('customer');
        if (! Gateways::available('nagad', 'customer')) {
            return back()->with('error', 'Nagad payment ekhon bondho ache.');
        }
        $inv = $customer->invoices()->findOrFail($invoice);
        $due = round((float) $inv->amount - (float) $inv->paid_amount, 2);
        if ($due < 1) {
            return back()->with('error', 'Ei bill age-i paid.');
        }

        $op = OnlinePayment::create(['customer_id' => $customer->id, 'invoice_id' => $inv->id, 'gateway' => 'nagad', 'amount' => $due, 'status' => 'initiated']);
        $order = 'N' . str_pad((string) $op->id, 8, '0', STR_PAD_LEFT) . now()->format('ymd');
        $op->update(['merchant_invoice' => $order]);

        try {
            $r = Nagad::start($order, $due, route('my.nagad.callback'), $request->ip());
        } catch (\Throwable $e) {
            report($e);
            $op->update(['status' => 'failed', 'response' => mb_substr($e->getMessage(), 0, 1000)]);
            return back()->with('error', 'Nagad er sathe connect kora jayni. Kichukkhon pore abar try koro.');
        }

        $op->update(['payment_id' => $r['payment_ref']]);
        return redirect()->away($r['url']);
    }

    public function callbackCustomer(Request $request)
    {
        $ref = (string) $request->query('payment_ref_id', '');
        $op = $ref !== '' ? OnlinePayment::where('gateway', 'nagad')->where('payment_id', $ref)->first() : null;
        if (! $op) {
            return redirect()->route('my.login')->withErrors(['login' => 'Payment paoa jayni.']);
        }

        $back = ($op->source ?? 'web') === 'app'
            ? redirect()->to(\Illuminate\Support\Facades\URL::temporarySignedRoute('app.pay.result', now()->addMinutes(30), ['op' => $op->id]))
            : ($request->session()->get('customer_id') == $op->customer_id ? redirect()->route('my.invoice', $op->invoice_id) : redirect()->route('my.login'));
        if ($op->status === 'completed') {
            return $back->with('success', 'Payment age-i receive hoyeche.');
        }
        if (! OnlinePayment::where('id', $op->id)->where('status', 'initiated')->update(['status' => 'processing'])) {
            return $back->with('error', 'Payment process hocche ba shesh hoyeche. Kichukkhon pore dekho.');
        }

        try {
            [$ok, $trx, $res] = $this->check($ref, (string) $op->merchant_invoice, (float) $op->amount, $request->ip());
        } catch (\Throwable $e) {
            report($e);
            $op->update(['status' => 'check', 'response' => mb_substr($e->getMessage(), 0, 1000)]);
            return $back->with('error', 'Payment confirm kora jayni. Taka kete thakle admin er sathe jogajog koro.');
        }

        if (! $ok) {
            $op->update(['status' => strtolower((string) ($res['status'] ?? '')) === 'cancelled' ? 'cancelled' : 'failed', 'response' => mb_substr(json_encode($res), 0, 1000)]);
            return $back->with('error', 'Payment sofol hoyni ba cancel kora hoyeche.');
        }

        PaymentRecorder::record($op->invoice, (float) $op->amount, 'nagad', $trx, 'Nagad (online)');
        $op->update(['status' => 'completed', 'trx_id' => $trx, 'response' => mb_substr(json_encode($res), 0, 1000)]);

        return $back->with('success', 'Payment sofol hoyeche. TrxID: ' . $trx);
    }

    // ---------------- Reseller ----------------
    public function payReseller(Request $request)
    {
        $reseller = $request->attributes->get('reseller');
        if ($reseller->online_fund_blocked) {
            return back()->with('error', 'Tomar online fund recharge bondho kora ache. Admin er sathe jogajog koro.');
        }
        if (! Gateways::available('nagad', 'reseller')) {
            return back()->with('error', 'Nagad payment ekhon bondho ache.');
        }
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:50', 'max:100000']]);

        $op = ResellerTopup::create(['reseller_id' => $reseller->id, 'gateway' => 'nagad', 'amount' => round((float) $data['amount'], 2), 'status' => 'initiated']);
        $order = 'R' . str_pad((string) $op->id, 8, '0', STR_PAD_LEFT) . now()->format('ymd');
        $op->update(['merchant_invoice' => $order]);

        try {
            $r = Nagad::start($order, (float) $op->amount, route('reseller.nagad.callback'), $request->ip());
        } catch (\Throwable $e) {
            report($e);
            $op->update(['status' => 'failed', 'response' => mb_substr($e->getMessage(), 0, 1000)]);
            return back()->with('error', 'Nagad er sathe connect kora jayni. Kichukkhon pore abar try koro.');
        }

        $op->update(['payment_id' => $r['payment_ref']]);
        return redirect()->away($r['url']);
    }

    public function callbackReseller(Request $request)
    {
        $ref = (string) $request->query('payment_ref_id', '');
        $op = $ref !== '' ? ResellerTopup::where('gateway', 'nagad')->where('payment_id', $ref)->first() : null;
        if (! $op) {
            return redirect()->route('reseller.login')->withErrors(['login' => 'Payment paoa jayni.']);
        }

        $back = $request->session()->get('reseller_id') == $op->reseller_id ? redirect()->route('reseller.fund') : redirect()->route('reseller.login');
        if ($op->status === 'completed') {
            return $back->with('success', 'Fund age-i add hoyeche.');
        }
        if (! ResellerTopup::where('id', $op->id)->where('status', 'initiated')->update(['status' => 'processing'])) {
            return $back->with('error', 'Payment process hocche ba shesh hoyeche. Kichukkhon pore dekho.');
        }

        try {
            [$ok, $trx, $res] = $this->check($ref, (string) $op->merchant_invoice, (float) $op->amount, $request->ip());
        } catch (\Throwable $e) {
            report($e);
            $op->update(['status' => 'check', 'response' => mb_substr($e->getMessage(), 0, 1000)]);
            return $back->with('error', 'Payment confirm kora jayni. Taka kete thakle admin er sathe jogajog koro.');
        }

        if (! $ok) {
            $op->update(['status' => strtolower((string) ($res['status'] ?? '')) === 'cancelled' ? 'cancelled' : 'failed', 'response' => mb_substr(json_encode($res), 0, 1000)]);
            return $back->with('error', 'Payment sofol hoyni ba cancel kora hoyeche.');
        }

        try {
            $txn = Wallet::credit($op->reseller_id, (float) $op->amount, 'nagad', $trx, 'Nagad auto top-up', 'Nagad (online)');
        } catch (\RuntimeException $e) {
            $op->update(['status' => 'check', 'trx_id' => $trx, 'response' => mb_substr(json_encode($res), 0, 1000)]);
            return $back->with('error', 'Payment hoyeche kintu balance e jug kora jayni (' . $e->getMessage() . '). Admin er sathe jogajog koro.');
        }

        $op->update(['status' => 'completed', 'trx_id' => $trx, 'response' => mb_substr(json_encode($res), 0, 1000)]);

        try {
            Sms::send(Reseller::find($op->reseller_id)->phone, sprintf('Fund added via Nagad: Tk %s. New balance: Tk %s. - %s',
                number_format((float) $op->amount), number_format($txn->balance_after), config('sms.company')), 'wallet');
        } catch (\Throwable $e) {
            report($e);
        }

        return $back->with('success', 'Fund add hoyeche. TrxID: ' . $trx . ' · Notun balance: ৳ ' . number_format($txn->balance_after, 2));
    }
}
