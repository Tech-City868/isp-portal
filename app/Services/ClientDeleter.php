<?php

namespace App\Services;

use App\Jobs\RemoveRouterUser;
use App\Models\Customer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ClientDeleter
{
    /** null = delete hoyeche, nahole karon (string) */
    public static function run(Customer $c, bool $force = false): ?string
    {
        $hasPay = DB::table('payments')->where('customer_id', $c->id)->exists()
            || DB::table('online_payments')->where('customer_id', $c->id)->where('status', 'completed')->exists();
        if ($hasPay && ! $force) {
            return 'payment ache';
        }

        $user = $c->pppoe_username;
        $router = $c->router;
        DB::transaction(fn () => $c->delete());

        if ($router && ($srv = RouterSync::server($router))) {
            RemoveRouterUser::dispatch($srv->id, $user)->onQueue('router');
        }
        Cache::forget('dash_finance_cards');

        return null;
    }
}
