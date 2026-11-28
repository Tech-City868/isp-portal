<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Services\ClientDeleter;
use App\Services\RouterSync;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ClientQuickController extends Controller
{
    public function sync(Customer $customer)
    {
        if (! RouterSync::server($customer->router)) {
            return back()->with('error', 'Client e Server (router) set nai, ba server inactive/API credential nai.');
        }
        RouterSync::queue($customer, ['kick' => false]);

        return back()->with('success', $customer->pppoe_username . ' router e sync er jonno queue e dewa hoyeche.');
    }

    public function expiry(Request $request, Customer $customer)
    {
        $data = $request->validate(['expiry_date' => ['required', 'date']]);
        $d = Carbon::parse($data['expiry_date']);

        if ($customer->status === 'active' && $d->lt(today())) {
            return back()->with('error', 'Active client er expiry date ajker age hote pare na.');
        }

        $customer->update(['expiry_date' => $d->toDateString()]);
        return back()->with('success', $customer->name . ' er expiry date ' . $d->format('d M Y') . ' kora hoyeche.');
    }

    public function extendInvoice(Request $request, int $invoice)
    {
        $inv = Invoice::with('customer')->findOrFail($invoice);
        $data = $request->validate(['date' => ['required', 'date', 'after:today', 'before_or_equal:' . today()->addDays(90)->toDateString()]]);

        if (! in_array($inv->status, ['unpaid', 'partial'], true)) {
            return back()->with('error', 'Ei bill paid, extension lagbe na.');
        }

        $date = Carbon::parse($data['date']);
        $inv->update(['due_date' => $date->toDateString()]);

        $c = $inv->customer;
        $c->grantExtension((int) today()->diffInDays($date, true));

        return back()->with('success', $c->name . ' er bill time ' . $date->format('d M Y') . ' porjonto barano hoyeche (ei din porjonto suspend hobe na).');
    }

    public function destroy(Request $request, Customer $customer)
    {
        $force = $request->boolean('force');
        if ($force && trim((string) $request->input('confirm')) !== $customer->pppoe_username) {
            return back()->with('error', 'Confirm er jonno PPPoE ID thik moto likho: ' . $customer->pppoe_username);
        }

        $name = $customer->name;
        $user = $customer->pppoe_username;

        if (ClientDeleter::run($customer, $force) !== null) {
            return back()->with('error', $name . ' er payment record ache. Delete korle hisab theke muche jabe, tai Left kore rakho. (Test client hole Delete e "Payment soho muche felo" tick koro.)');
        }

        return back()->with('success', "{$name} ({$user}) delete hoyeche.");
    }
}
