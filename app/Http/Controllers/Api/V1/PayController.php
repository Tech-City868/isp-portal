<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\OnlinePayment;
use App\Services\Bkash;
use App\Services\Gateways;
use App\Services\Nagad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayController extends Controller
{
    private function err(string $m, string $code, int $status): JsonResponse
    {
        return response()->json(['message' => $m, 'code' => $code], $status);
    }

    public function methods(): JsonResponse
    {
        return response()->json(['data' => [
            'bkash' => Gateways::available('bkash', 'customer'),
            'nagad' => Gateways::available('nagad', 'customer'),
        ]]);
    }

    public function pay(Request $request, int $id): JsonResponse
    {
        $c = $request->attributes->get('customer');
        if ($c->reseller_id) {
            return $this->err('Reseller er client der bill nai.', 'not_allowed', 403);
        }

        $d = $request->validate(['gateway' => ['required', 'in:bkash,nagad']]);
        if (! Gateways::available($d['gateway'], 'customer')) {
            return $this->err(ucfirst($d['gateway']) . ' payment ekhon bondho ache.', 'gateway_disabled', 422);
        }

        $inv = $c->invoices()->find($id);
        if (! $inv) {
            return $this->err('Bill paoa jayni.', 'not_found', 404);
        }
        $due = round((float) $inv->amount - (float) $inv->paid_amount, 2);
        if ($due < 1) {
            return $this->err('Ei bill age-i paid.', 'already_paid', 422);
        }
        if (OnlinePayment::where('customer_id', $c->id)->where('created_at', '>=', now()->subMinutes(10))->count() >= 5) {
            return $this->err('Onek bar payment chesta hoyeche. Kichukkhon pore try koro.', 'too_many_attempts', 429);
        }

        $op = OnlinePayment::create(['customer_id' => $c->id, 'invoice_id' => $inv->id, 'gateway' => $d['gateway'], 'amount' => $due, 'status' => 'initiated']);
        DB::table('online_payments')->where('id', $op->id)->update(['source' => 'app']);

        try {
            if ($d['gateway'] === 'bkash') {
                $op->update(['merchant_invoice' => $inv->invoice_no . '-' . $op->id]);
                $res = Bkash::create($op, (string) $c->phone);
                if (($res['statusCode'] ?? '') !== '0000' || empty($res['bkashURL']) || empty($res['paymentID'])) {
                    throw new \RuntimeException('bKash start fail: ' . json_encode($res));
                }
                $url = $res['bkashURL'];
                $pid = $res['paymentID'];
            } else {
                $order = 'N' . str_pad((string) $op->id, 8, '0', STR_PAD_LEFT) . now()->format('ymd');
                $op->update(['merchant_invoice' => $order]);
                $r = Nagad::start($order, $due, route('my.nagad.callback'), $request->ip());
                $url = $r['url'];
                $pid = $r['payment_ref'];
            }
        } catch (\Throwable $e) {
            report($e);
            $op->update(['status' => 'failed', 'response' => mb_substr($e->getMessage(), 0, 1000)]);
            return $this->err('Gateway er sathe connect kora jayni. Kichukkhon pore abar try koro.', 'gateway_error', 502);
        }

        $op->update(['payment_id' => $pid]);

        return response()->json(['data' => [
            'online_payment_id' => $op->id, 'gateway' => $d['gateway'], 'amount' => $due, 'url' => $url, 'status' => 'initiated',
        ]]);
    }

    public function status(Request $request, int $id): JsonResponse
    {
        $c = $request->attributes->get('customer');
        $op = OnlinePayment::where('customer_id', $c->id)->where('id', $id)->first();
        if (! $op) {
            return $this->err('Payment paoa jayni.', 'not_found', 404);
        }

        return response()->json(['data' => [
            'id' => $op->id, 'status' => $op->status, 'gateway' => $op->gateway, 'amount' => (float) $op->amount,
            'trx_id' => $op->trx_id, 'invoice_id' => $op->invoice_id,
            'final' => in_array($op->status, ['completed', 'failed', 'cancelled', 'check'], true),
        ]]);
    }
}
