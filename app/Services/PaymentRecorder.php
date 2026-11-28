<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class PaymentRecorder
{
    public static function record(Invoice $invoice, float $amount, string $method, ?string $trxId, string $receivedBy): Payment
    {
        $payment = DB::transaction(function () use ($invoice, $amount, $method, $trxId, $receivedBy) {
            if ($trxId) {
                $existing = Payment::where('method', $method)->where('trx_id', $trxId)->first();
                if ($existing) {
                    return $existing;
                }
            }

            $inv = Invoice::lockForUpdate()->findOrFail($invoice->id);
            $paid = round((float) $inv->paid_amount + $amount, 2);

            $payment = Payment::create([
                'customer_id' => $inv->customer_id,
                'invoice_id' => $inv->id,
                'amount' => $amount,
                'method' => $method,
                'trx_id' => $trxId,
                'status' => 'completed',
                'paid_at' => now(),
                'received_by' => $receivedBy,
            ]);

            $inv->update([
                'paid_amount' => $paid,
                'status' => $paid >= (float) $inv->amount ? 'paid' : 'partial',
            ]);

            $hasDue = Invoice::where('customer_id', $inv->customer_id)
                ->whereIn('status', ['unpaid', 'partial'])->exists();
            if (! $hasDue) {
                Customer::where('id', $inv->customer_id)->where('status', 'suspended')->where('suspend_reason', 'overdue')->get()->each->update(['status' => 'active']);
            }

            $payment->wasRecentlyCreated = true;
            return $payment;
        });

        if ($payment->wasRecentlyCreated) {
            try {
                $inv = Invoice::with('customer')->find($invoice->id);
                Sms::send(
                    $inv->customer->phone,
                    sprintf('Payment received: Tk %s for %s. Remaining due: Tk %s. Thank you. - %s',
                        number_format($amount), $inv->invoice_no, number_format($inv->due), config('sms.company')),
                    'payment',
                    $inv->customer_id
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $payment;
    }
}
