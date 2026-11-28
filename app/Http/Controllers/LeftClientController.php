<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Reseller;
use App\Services\ResellerBilling;
use Illuminate\Http\Request;

class LeftClientController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $type = (string) $request->query('type', '');
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('from')) ? $request->query('from') : null;
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('to')) ? $request->query('to') : null;

        $clients = Customer::with('package', 'reseller')->where('status', 'disconnected')
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")
                ->orWhere('pppoe_username', 'like', "%{$q}%")->orWhere('customer_code', 'like', "%{$q}%")))
            ->when($type === 'direct', fn ($x) => $x->whereNull('reseller_id'))
            ->when($type === 'reseller', fn ($x) => $x->whereNotNull('reseller_id'))
            ->when($from, fn ($x) => $x->where('left_at', '>=', $from))
            ->when($to, fn ($x) => $x->where('left_at', '<=', $to))
            ->orderByDesc('left_at')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('left_clients.index', compact('clients', 'q', 'type', 'from', 'to'));
    }

    public function rejoin(Request $request, Customer $customer)
    {
        abort_unless($customer->status === 'disconnected', 404);
        $data = $request->validate(['expiry_date' => ['nullable', 'date', 'after_or_equal:today']]);
        $expiry = $data['expiry_date'] ?? null;

        if (! $expiry && $customer->expiry_date && $customer->expiry_date->lt(today())) {
            return back()->with('error', 'Expiry date pare geche. Rejoin korte notun expiry date dao.');
        }

        if ($customer->reseller_id) {
            if ((float) Reseller::where('id', $customer->reseller_id)->value('balance') <= 0) {
                return back()->with('error', 'Reseller er balance nai. Age reseller e fund add koro.');
            }
            if (ResellerBilling::rate($customer->reseller_id, (int) $customer->package_id) === null) {
                return back()->with('error', 'Reseller er tariff e ei user er package nai.');
            }
        }

        $customer->update(['status' => 'active', 'reseller_blocked' => false] + ($expiry ? ['expiry_date' => $expiry] : []));

        return back()->with('success', $customer->name . ' rejoin hoyeche, ekhon Active.');
    }
}
