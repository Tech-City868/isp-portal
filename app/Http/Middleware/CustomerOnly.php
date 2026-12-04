<?php

namespace App\Http\Middleware;

use App\Models\Customer;
use Closure;
use Illuminate\Http\Request;

class CustomerOnly
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();

        if (! $u instanceof Customer || $u->status === 'disconnected') {
            if ($u instanceof Customer) {
                $u->tokens()->delete();
            }
            return response()->json(['message' => 'Session shesh. Abar login koro.', 'code' => 'unauthenticated'], 401);
        }

        $request->attributes->set('customer', $u);
        return $next($request);
    }
}
