<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        if (property_exists($user, 'is_active') || isset($user->is_active)) {
            if (! $user->is_active) {
                abort(403, 'Apnar staff account inactive ache. Admin er sathe jogajog korun.');
            }
        }

        if ($user->is_super_admin) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        if (! $routeName) {
            return $next($request);
        }

        if ($routeName === 'dashboard') {
            return $next($request);
        }

        $modules = config('permissions.modules', []);
        $matchedModules = [];

        foreach ($modules as $key => $cfg) {
            foreach ($cfg['routes'] ?? [] as $pattern) {
                if ($request->routeIs($pattern)) {
                    $matchedModules[] = $key;
                    break;
                }
            }
        }

        if (empty($matchedModules)) {
            return $next($request);
        }

        if ($user->hasAnyPermission($matchedModules)) {
            return $next($request);
        }

        abort(403, 'Ei section/action er permission apnake deya hoyni.');
    }
}
