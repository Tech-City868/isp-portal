<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Lookup;
use App\Models\Package;
use App\Support\ClientFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientListController extends Controller
{
    public static function filterData(): array
    {
        return [
            'lookups' => Lookup::where('is_active', true)->orderBy('name')->get()->groupBy('type'),
            'packages' => Package::orderBy('price')->get(['id', 'name']),
            'routers' => Customer::whereNull('reseller_id')->whereNotNull('router')->where('router', '!=', '')
                ->distinct()->orderBy('router')->pluck('router'),
        ];
    }

    public function index(Request $request)
    {
        $customers = ClientFilter::apply(Customer::query()->whereNull('reseller_id'), $request)
            ->with('package', 'zone')->orderByDesc('id')->paginate(25)->withQueryString();

        $direct = fn () => Customer::query()->whereNull('reseller_id');
        $tiles = [
            'running' => $direct()->where('status', 'active')->count(),
            'new' => $direct()->where('created_at', '>=', now()->startOfMonth())->count(),
            'renewed' => DB::table('payments')->join('customers', 'customers.id', '=', 'payments.customer_id')
                ->whereNull('customers.reseller_id')->where('payments.status', 'completed')
                ->whereMonth('payments.paid_at', now()->month)->whereYear('payments.paid_at', now()->year)
                ->distinct()->count('payments.customer_id'),
            'waiver' => $direct()->where('is_waiver', true)->count(),
        ];

        $qs = (string) $request->getQueryString();

        return view('customers.index', array_merge(self::filterData(), compact('customers', 'tiles', 'qs')));
    }
}
