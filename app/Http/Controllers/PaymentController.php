<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceDiscount;
use App\Models\Payment;
use App\Services\Sms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $payments = Payment::with('customer', 'invoice')
            ->when($q !== '', function ($query) use ($q) {
                $query->where('trx_id', 'like', "%{$q}%")
                    ->orWhereHas('customer', fn ($w) => $w->where('name', 'like', "%{$q}%")
                        ->orWhere('pppoe_username', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"));
            })
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return view('payments.index', compact('payments', 'q'));
    }

    public function store(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'amount' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'discount_reason' => ['nullable', 'string', 'max:200'],
            'method' => ['required', Rule::in(['cash', 'bkash', 'nagad', 'rocket', 'card', 'bank'])],
            'trx_id' => ['nullable', 'string', 'max:100'],
        ]);

        $pay = round((float) ($data['amount'] ?? 0), 2);
        $disc = round((float) ($data['discount'] ?? 0), 2);

        if ($pay <= 0 && $disc <= 0) {
            return back()->withErrors(['amount' => 'Payment amount ba discount dao.'])->withInput();
        }

        $error = null;

        DB::transaction(function () use ($invoice, $data, $pay, $disc, &$error) {
            $inv = Invoice::lockForUpdate()->findOrFail($invoice->id);
            $due = round((float) $inv->amount - (float) $inv->paid_amount, 2);

            if ($due <= 0) {
                $error = 'Ei invoice age-i paid.';
                return;
            }
            if ($pay + $disc > $due + 0.001) {
                $error = 'Payment + discount (৳ ' . number_format($pay + $disc, 2) . ') due (৳ ' . number_format($due, 2) . ') er beshi hote pare na.';
                return;
            }

            if ($disc > 0) {
                $inv->amount = round((float) $inv->amount - $disc, 2);
                $inv->discount = round((float) $inv->discount + $disc, 2);
                InvoiceDiscount::create([
                    'invoice_id' => $inv->id, 'customer_id' => $inv->customer_id, 'amount' => $disc,
                    'reason' => ($data['discount_reason'] ?? '') !== '' ? $data['discount_reason'] : null,
                    'given_by' => auth()->user()->name,
                ]);
            }

            if ($pay > 0) {
                Payment::create([
                    'customer_id' => $inv->customer_id, 'invoice_id' => $inv->id, 'amount' => $pay,
                    'method' => $data['method'], 'trx_id' => ($data['trx_id'] ?? '') !== '' ? $data['trx_id'] : null,
                    'status' => 'completed', 'paid_at' => now(), 'received_by' => auth()->user()->name,
                ]);
            }

            $inv->paid_amount = round((float) $inv->paid_amount + $pay, 2);
            $inv->status = $inv->paid_amount >= (float) $inv->amount - 0.001 ? 'paid' : ($inv->paid_amount > 0 ? 'partial' : 'unpaid');
            $inv->save();

            $hasDue = Invoice::where('customer_id', $inv->customer_id)->whereIn('status', ['unpaid', 'partial'])->exists();
            if (! $hasDue) {
                Customer::where('id', $inv->customer_id)->where('status', 'suspended')->where('suspend_reason', 'overdue')
                    ->get()->each->update(['status' => 'active']);
            }
        });

        if ($error) {
            return back()->withErrors(['amount' => $error])->withInput();
        }

        Cache::forget('dash_finance_cards');

        if ($pay > 0) {
            try {
                $invoice->refresh()->load('customer');
                Sms::send(
                    $invoice->customer->phone,
                    sprintf('Payment received: Tk %s for %s. Remaining due: Tk %s. Thank you. - %s',
                        number_format($pay), $invoice->invoice_no, number_format($invoice->due), config('sms.company')),
                    'payment',
                    $invoice->customer_id
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return ($request->input('back') === 'list' ? back() : redirect()->route('invoices.show', $invoice))->with('success', 'Payment receive hoyeche.' . ($disc > 0 ? ' Discount: ৳ ' . number_format($disc, 2) : ''));
    }

    public function collect(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(['cash', 'bkash', 'nagad', 'rocket', 'card', 'bank'])],
            'trx_id' => ['nullable', 'string', 'max:100'],
        ]);
        $amount = round((float) $data['amount'], 2);
        $error = null;
        $count = 0;

        DB::transaction(function () use ($invoice, $data, $amount, &$error, &$count) {
            $list = Invoice::where('customer_id', $invoice->customer_id)->whereIn('status', ['unpaid', 'partial'])
                ->orderBy('billing_month')->orderBy('id')->lockForUpdate()->get();
            $total = round($list->sum(fn ($i) => (float) $i->amount - (float) $i->paid_amount), 2);

            if ($total <= 0) {
                $error = 'Kono due nai.';
                return;
            }
            if ($amount > $total + 0.001) {
                $error = 'Amount (৳ ' . number_format($amount, 2) . ') total due (৳ ' . number_format($total, 2) . ') er beshi.';
                return;
            }

            $left = $amount;
            foreach ($list as $inv) {
                if ($left <= 0.004) {
                    break;
                }
                $due = round((float) $inv->amount - (float) $inv->paid_amount, 2);
                $pay = min($left, $due);

                Payment::create([
                    'customer_id' => $inv->customer_id, 'invoice_id' => $inv->id, 'amount' => $pay, 'method' => $data['method'],
                    'trx_id' => ($data['trx_id'] ?? '') !== '' ? $data['trx_id'] : null, 'status' => 'completed', 'paid_at' => now(),
                    'received_by' => auth()->user()->name,
                ]);
                $inv->paid_amount = round((float) $inv->paid_amount + $pay, 2);
                $inv->status = $inv->paid_amount >= (float) $inv->amount - 0.001 ? 'paid' : 'partial';
                $inv->save();
                $left = round($left - $pay, 2);
                $count++;
            }

            if (! Invoice::where('customer_id', $invoice->customer_id)->whereIn('status', ['unpaid', 'partial'])->exists()) {
                Customer::where('id', $invoice->customer_id)->where('status', 'suspended')->where('suspend_reason', 'overdue')
                    ->get()->each->update(['status' => 'active']);
            }
        });

        if ($error) {
            return back()->with('error', $error);
        }
        Cache::forget('dash_finance_cards');

        try {
            $c = Customer::find($invoice->customer_id);
            $left = (float) Invoice::where('customer_id', $c->id)->whereIn('status', ['unpaid', 'partial'])->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as d')->value('d');
            Sms::send($c->phone, sprintf('Payment received: Tk %s. Remaining due: Tk %s. Thank you. - %s', number_format($amount), number_format($left), config('sms.company')), 'payment', $c->id);
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Payment receive hoyeche (' . $count . ' ta bill e, purono due age).');
    }
}
