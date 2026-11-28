<?php

namespace App\Services;

use App\Jobs\KickRouterUser;
use Illuminate\Support\Facades\DB;

class RadiusDisconnect
{
    /** Session kete dewar job queue e dey. @return array{sessions:int, acked:int, messages:array<int,string>} */
    public static function user(string $username): array
    {
        $r = ['sessions' => 0, 'acked' => 0, 'messages' => []];

        $ips = DB::table('radacct')->where('username', $username)->whereNull('acctstoptime')
            ->whereRaw('COALESCE(acctupdatetime, acctstarttime) >= NOW() - INTERVAL 1 DAY')->pluck('nasipaddress')->unique();

        foreach ($ips as $ip) {
            $r['sessions']++;
            $srv = DB::table('mikrotik_servers')->where('ip', $ip)->where('is_active', true)->whereNotNull('api_password')->first();
            if ($srv) {
                KickRouterUser::dispatch($srv->id, $username)->onQueue('router');
                $r['acked']++;
            } else {
                $r['messages'][] = "Router {$ip} portal e add kora nai";
            }
        }

        return $r;
    }
}
