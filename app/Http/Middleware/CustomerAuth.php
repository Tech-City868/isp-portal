<?php

namespace App\Http\Middleware;

use App\Models\Customer;
use Closure;
use Illuminate\Http\Request;

class CustomerAuth
{
    public function handle(Request $request, Closure $next)
    {
        $id = $request->session()->get('customer_id');
        $customer = $id ? Customer::find($id) : null;

        if (! $customer) {
            $request->session()->forget('customer_id');
            return redirect()->route('my.login');
        }

        $request->attributes->set('customer', $customer);
        return $next($request);
    }
}
