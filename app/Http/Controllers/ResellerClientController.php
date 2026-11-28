<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Reseller;
use Illuminate\Http\Request;

class ResellerClientController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $reseller = $request->query('reseller');

        $clients = Customer::with('package', 'reseller')->whereNotNull('reseller_id')
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")
                ->orWhere('pppoe_username', 'like', "%{$q}%")->orWhere('customer_code', 'like', "%{$q}%")))
            ->when($status, fn ($x) => $x->where('status', $status))
            ->when(ctype_digit((string) $reseller), fn ($x) => $x->where('reseller_id', (int) $reseller))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        $resellers = Reseller::orderBy('name')->get(['id', 'name']);

        return view('resellers.clients', compact('clients', 'q', 'status', 'reseller', 'resellers'));
    }
}
