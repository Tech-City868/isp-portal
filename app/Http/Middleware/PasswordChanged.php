<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PasswordChanged
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->attributes->get('customer')?->must_change_password) {
            return response()->json(['message' => 'Age password bodlao.', 'code' => 'password_change_required'], 403);
        }
        return $next($request);
    }
}
