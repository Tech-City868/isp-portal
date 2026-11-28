<?php

namespace App\Http\Middleware;

use App\Models\Reseller;
use Closure;
use Illuminate\Http\Request;

class ResellerAuth
{
    public function handle(Request $request, Closure $next)
    {
        $id = $request->session()->get('reseller_id');
        $reseller = $id ? Reseller::find($id) : null;

        if (! $reseller || $reseller->status !== 'active') {
            $request->session()->forget('reseller_id');
            return redirect()->route('reseller.login');
        }

        $request->attributes->set('reseller', $reseller);
        return $next($request);
    }
}
