<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class RouterSessions
{
    public static function uptime(string $u): int
    {
        $s = 0;
        foreach (['w' => 604800, 'd' => 86400, 'h' => 3600, 'm' => 60, 's' => 1] as $k => $mul) {
            if (preg_match('/(\d+)' . $k . '/', $u, $m)) {
                $s += (int) $m[1] * $mul;
            }
        }
        return $s;
    }

    /** Router er active PPPoE session ke radacct e likhe (Online page, usage er jonno). [active, closed] */
    public static function poll(object $srv): array
    {
        $api = Mikrotik::connect($srv);
        try {
            $active = $api->cmd(['/ppp/active/print', '?service=pppoe', '=.proplist=name,address,caller-id,uptime,session-id']);
            $stats = [];
            foreach ($api->cmd(['/interface/print', '?type=pppoe-in', '=.proplist=name,rx-byte,tx-byte']) as $i) {
                $u = preg_replace('/^<pppoe-(.*)>$/', '$1', (string) ($i['name'] ?? ''));
                $stats[$u] = [(int) ($i['rx-byte'] ?? 0), (int) ($i['tx-byte'] ?? 0)];
            }
        } finally {
            $api->close();
        }

        $ip = $srv->ip;
        $now = now();
        $open = DB::table('radacct')->where('nasipaddress', $ip)->whereNull('acctstoptime')
            ->get(['radacctid', 'username', 'acctsessionid'])->keyBy(fn ($r) => $r->username . '|' . $r->acctsessionid);
        $seen = [];

        foreach ($active as $a) {
            $u = (string) ($a['name'] ?? '');
            if ($u === '') {
                continue;
            }
            $sid = (string) ($a['session-id'] ?? md5($u));
            $key = $u . '|' . $sid;
            $seen[$key] = true;
            $sec = self::uptime((string) ($a['uptime'] ?? '0s'));
            [$rx, $tx] = $stats[$u] ?? [0, 0];

            $vals = ['acctupdatetime' => $now, 'acctsessiontime' => $sec, 'acctinputoctets' => $rx, 'acctoutputoctets' => $tx, 'framedipaddress' => (string) ($a['address'] ?? '')];

            if (isset($open[$key])) {
                DB::table('radacct')->where('radacctid', $open[$key]->radacctid)->update($vals);
            } else {
                DB::table('radacct')->insert($vals + [
                    'acctsessionid' => $sid, 'acctuniqueid' => md5($ip . '|' . $sid . '|' . $u . '|' . microtime(true)), 'username' => $u,
                    'nasipaddress' => $ip, 'acctstarttime' => now()->subSeconds($sec), 'callingstationid' => (string) ($a['caller-id'] ?? ''),
                ]);
            }
        }

        $closed = 0;
        foreach ($open as $key => $r) {
            if (! isset($seen[$key])) {
                DB::table('radacct')->where('radacctid', $r->radacctid)->update(['acctstoptime' => $now, 'acctterminatecause' => 'Lost-Carrier']);
                $closed++;
            }
        }

        return [count($seen), $closed];
    }
}
