<?php

namespace App\Http\Controllers;

use App\Services\Mikrotik;
use App\Services\RadiusDisconnect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OnlineController extends Controller
{
    public function index(Request $request)
    {
        $cutoff = now()->subMinutes(15)->toDateTimeString();
        $search = trim((string) $request->query('q', ''));
        $server = trim((string) $request->query('server', ''));
        $status = trim((string) $request->query('status', ''));

        $baseActive = DB::table('radacct as a')
            ->whereNull('a.acctstoptime')
            ->whereRaw('COALESCE(a.acctupdatetime, a.acctstarttime) >= ?', [$cutoff]);

        $onlineNow = (int) (clone $baseActive)->distinct('a.username')->count('a.username');
        $totalCustomers = Schema::hasTable('customers') ? (int) DB::table('customers')->count() : $onlineNow;
        $offlineCount = max($totalCustomers - $onlineNow, 0);

        $query = DB::table('radacct as a')
            ->leftJoin('customers as c', 'c.pppoe_username', '=', 'a.username')
            ->whereNull('a.acctstoptime')
            ->whereRaw('COALESCE(a.acctupdatetime, a.acctstarttime) >= ?', [$cutoff]);

        if ($server !== '') {
            $query->where('a.nasipaddress', $server);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('a.username', 'like', "%{$search}%")
                    ->orWhere('a.framedipaddress', 'like', "%{$search}%")
                    ->orWhere('c.name', 'like', "%{$search}%")
                    ->orWhere('c.phone', 'like', "%{$search}%");
            });
        }

        if ($status === 'connected') {
            $query->whereNotNull('a.framedipaddress')->where('a.framedipaddress', '!=', '');
        }

        $sessions = $query
            ->select(
                'a.radacctid',
                'a.username',
                'a.nasipaddress',
                'a.framedipaddress',
                'a.callingstationid',
                'a.acctstarttime',
                'a.acctupdatetime',
                'a.acctinputoctets',
                'a.acctoutputoctets',
                'c.id as customer_id',
                'c.name',
                'c.phone'
            )
            ->selectRaw('GREATEST(COALESCE(TIMESTAMPDIFF(SECOND, a.acctstarttime, UTC_TIMESTAMP()), 0), 0) as up_sec')
            ->orderByDesc('a.acctstarttime')
            ->paginate(25)
            ->withQueryString();

        $servers = DB::table('radacct')
            ->whereNotNull('nasipaddress')
            ->where('nasipaddress', '!=', '')
            ->distinct()
            ->orderBy('nasipaddress')
            ->pluck('nasipaddress');

        $online = $onlineNow;

        return view('online.index', compact(
            'sessions',
            'online',
            'onlineNow',
            'totalCustomers',
            'offlineCount',
            'servers',
            'search',
            'server',
            'status'
        ));
    }

    public function disconnect(Request $request)
    {
        $data = $request->validate(['username' => ['required', 'regex:/^[A-Za-z0-9._@-]{1,64}$/']]);
        $r = RadiusDisconnect::user($data['username']);

        if ($r['sessions'] === 0) {
            return back()->with('success', 'Ei user ekhon online na.');
        }
        if ($r['acked'] === $r['sessions']) {
            return back()->with('success', "Disconnect acked ({$r['acked']}/{$r['sessions']}) for {$data['username']}.");
        }

        return back()->with('error', "Disconnect partial/failed ({$r['acked']}/{$r['sessions']}) for {$data['username']}.");
    }

    public function recheck(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'regex:/^[A-Za-z0-9._@-]{1,64}$/'],
        ]);

        $cutoff = now()->subMinutes(15)->toDateTimeString();

        $session = DB::table('radacct as a')
            ->leftJoin('customers as c', 'c.pppoe_username', '=', 'a.username')
            ->where('a.username', $data['username'])
            ->whereNull('a.acctstoptime')
            ->whereRaw('COALESCE(a.acctupdatetime, a.acctstarttime) >= ?', [$cutoff])
            ->select(
                'a.username',
                'a.nasipaddress',
                'a.framedipaddress',
                'a.acctinputoctets',
                'a.acctoutputoctets',
                'c.name'
            )
            ->selectRaw('GREATEST(COALESCE(TIMESTAMPDIFF(SECOND, a.acctstarttime, UTC_TIMESTAMP()), 0), 0) as up_sec')
            ->orderByDesc('a.radacctid')
            ->first();

        return response()->json([
            'success' => true,
            'online' => (bool) $session,
            'data' => $session,
        ]);
    }

    public function ping(Request $request)
    {
        $data = $request->validate([
            'host' => ['required', 'ip'],
            'client' => ['nullable', 'string', 'max:120'],
            'server' => ['nullable', 'string', 'max:120'],
            'count' => ['nullable', 'integer', 'min:5', 'max:20'],
        ]);

        $host = $data['host'];
        $count = (int) ($data['count'] ?? 20);
        $routerIp = trim((string) ($data['server'] ?? ''));
        $serverLabel = $routerIp !== '' ? $routerIp : 'MikroTik Router';
        $rtts = [];
        $source = 'mikrotik';
        $routerError = null;

        $srv = $this->findMikrotikServer($routerIp);
        if ($srv) {
            $serverLabel = $srv->name ?: $srv->ip;
            try {
                $api = Mikrotik::connect($srv);
                $rows = $api->cmd([
                    '/ping',
                    '=address=' . $host,
                    '=count=' . $count,
                    '=interval=0.2s',
                ]);
                $api->close();

                foreach ($rows as $row) {
                    if (! isset($row['seq'])) {
                        continue;
                    }
                    if (isset($row['time']) && preg_match('/([0-9.]+)\s*(ms|us)/i', (string) $row['time'], $m)) {
                        $val = (float) $m[1];
                        if (strtolower($m[2]) === 'us') {
                            $val = $val / 1000.0;
                        }
                        $rtts[] = round($val, 2);
                    } else {
                        $rtts[] = null;
                    }
                }
            } catch (\Throwable $e) {
                $routerError = $e->getMessage();
            }
        } else {
            $routerError = 'Active MikroTik server record paoa jayni.';
        }

        if (empty($rtts)) {
            $source = 'server_fallback';
            for ($i = 0; $i < $count; $i++) {
                $cmd = sprintf('ping -c 1 -W 1 %s 2>/dev/null', escapeshellarg($host));
                $out = shell_exec($cmd);
                if ($out && preg_match('/time[=<]\s*([0-9.]+)\s*ms/i', $out, $m)) {
                    $rtts[] = round((float) $m[1], 2);
                } else {
                    $rtts[] = null;
                }
            }
        }

        $valid = array_values(array_filter($rtts, fn ($v) => $v !== null));
        $sent = count($rtts);
        $received = count($valid);
        $lost = max($sent - $received, 0);
        $lossPct = $sent > 0 ? round(($lost / $sent) * 100, 1) : 100.0;
        $avgMs = $received > 0 ? round(array_sum($valid) / $received, 2) : null;
        $minMs = $received > 0 ? min($valid) : null;
        $maxMs = $received > 0 ? max($valid) : null;

        return response()->json([
            'success' => true,
            'data' => [
                'client' => $data['client'] ?? $host,
                'host' => $host,
                'server' => $serverLabel,
                'source' => $source,
                'router_error' => $routerError,
                'sent' => $sent,
                'received' => $received,
                'lost' => $lost,
                'packet_loss_pct' => $lossPct,
                'avg_rtt_ms' => $avgMs,
                'min_rtt_ms' => $minMs,
                'max_rtt_ms' => $maxMs,
                'healthy' => $lossPct === 0.0 && $received > 0,
                'samples' => $rtts,
            ],
        ]);
    }

    public function traffic(Request $request)
    {
        $username = trim((string) $request->query('username', ''));
        $cutoff = now()->subMinutes(15)->toDateTimeString();

        $row = DB::table('radacct as a')
            ->leftJoin('customers as c', 'c.pppoe_username', '=', 'a.username')
            ->where('a.username', $username)
            ->whereNull('a.acctstoptime')
            ->whereRaw('COALESCE(a.acctupdatetime, a.acctstarttime) >= ?', [$cutoff])
            ->select(
                'a.radacctid',
                'a.username',
                'a.nasipaddress',
                'a.framedipaddress',
                'a.callingstationid',
                'a.acctinputoctets',
                'a.acctoutputoctets',
                'c.id as customer_id',
                'c.name',
                'c.phone'
            )
            ->selectRaw('GREATEST(COALESCE(TIMESTAMPDIFF(SECOND, a.acctstarttime, UTC_TIMESTAMP()), 0), 0) as up_sec')
            ->orderByDesc('a.radacctid')
            ->first();

        if (! $row) {
            return response()->json([
                'success' => false,
                'message' => 'Active session not found.',
            ], 404);
        }

        $nowLabel = now(config('app.timezone', 'Asia/Dhaka'))->format('g:i:sa');
        $srv = $this->findMikrotikServer((string) $row->nasipaddress);

        $dlKbps = 0.0;
        $ulKbps = 0.0;
        $gotLiveRate = false;
        $connections = [];

        if ($srv) {
            try {
                $api = Mikrotik::connect($srv);

                $ifaceName = '<pppoe-' . $row->username . '>';
                $mon = $api->cmd([
                    '/interface/monitor-traffic',
                    '=interface=' . $ifaceName,
                    '=once=',
                ]);
                if (! empty($mon[0])) {
                    $txBps = (float) ($mon[0]['tx-bits-per-second'] ?? 0);
                    $rxBps = (float) ($mon[0]['rx-bits-per-second'] ?? 0);
                    $dlKbps = round($txBps / 1000.0, 2);
                    $ulKbps = round($rxBps / 1000.0, 2);
                    $gotLiveRate = true;
                }

                if (! empty($row->framedipaddress)) {
                    $allConns = $api->cmd([
                        '/ip/firewall/connection/print',
                    ]);
                    $clientIp = (string) $row->framedipaddress;
                    $conns = [];
                    foreach ($allConns as $c) {
                        $cSrc = explode(':', (string) ($c['src-address'] ?? ''))[0];
                        $cDst = explode(':', (string) ($c['dst-address'] ?? ''))[0];
                        $remoteIp = null;
                        if ($cSrc === $clientIp && $cDst !== '' && $cDst !== $clientIp) {
                            $remoteIp = $cDst;
                        } elseif ($cDst === $clientIp && $cSrc !== '' && $cSrc !== $clientIp) {
                            $remoteIp = $cSrc;
                        }
                        if ($remoteIp !== null) {
                            $c['_remote_ip'] = $remoteIp;
                            $conns[] = $c;
                        }
                    }
                    usort($conns, function ($a, $b) {
                        $aBytes = ((float) ($a['orig-bytes'] ?? 0)) + ((float) ($a['repl-bytes'] ?? 0));
                        $bBytes = ((float) ($b['orig-bytes'] ?? 0)) + ((float) ($b['repl-bytes'] ?? 0));
                        return $bBytes <=> $aBytes;
                    });
                    $connections = $this->buildAsConnections($conns, $dlKbps, $ulKbps);
                }

                $api->close();
            } catch (\Throwable $e) {
                // Router temporary error handled below
            }
        }

        $dlBytes = (float) ($row->acctoutputoctets ?? 0);
        $ulBytes = (float) ($row->acctinputoctets ?? 0);

        if (! $gotLiveRate) {
            $cacheKey = 'online_traffic_prev_' . md5($row->username . '_' . $row->radacctid);
            $prev = Cache::get($cacheKey);
            $nowTs = microtime(true);

            if (is_array($prev) && ($nowTs - $prev['ts']) > 0.2) {
                $dt = max($nowTs - $prev['ts'], 1.0);
                $dlKbps = round(max(0.0, (($dlBytes - $prev['dl']) * 8.0) / 1000.0 / $dt), 1);
                $ulKbps = round(max(0.0, (($ulBytes - $prev['ul']) * 8.0) / 1000.0 / $dt), 1);
            }
            Cache::put($cacheKey, ['ts' => $nowTs, 'dl' => $dlBytes, 'ul' => $ulBytes], now()->addMinutes(10));
        }

        if (empty($connections)) {
            $connections[] = [
                'as_number' => 'AS00000',
                'network' => 'Active PPPoE Session',
                'region' => 'LOCAL',
                'remote_ip' => $row->framedipaddress ?: '-',
                'bgp_prefix' => $row->framedipaddress ? preg_replace('/\.\d+$/', '.0/24', $row->framedipaddress) : '-',
                'ip_count' => 1,
                'ips' => [$row->framedipaddress ?: '-'],
                'download_kbps' => $dlKbps,
                'upload_kbps' => $ulKbps,
                'share_pct' => 100.0,
            ];
        } else {
            $totalRate = max(array_sum(array_map(fn ($c) => $c['download_kbps'] + $c['upload_kbps'], $connections)), 0.1);
            foreach ($connections as &$c) {
                $c['share_pct'] = round((($c['download_kbps'] + $c['upload_kbps']) / $totalRate) * 100, 1);
            }
            unset($c);
        }

        $uniqueIps = collect($connections)->pluck('ips')->flatten()->filter(fn ($ip) => $ip && $ip !== '-')->unique()->values();
        $uniqueNetworks = collect($connections)->pluck('as_number')->filter()->unique()->values();

        return response()->json([
            'success' => true,
            'data' => [
                'client_name' => $row->name ?? $row->username,
                'client_code' => $row->customer_id ?? $row->radacctid,
                'username' => $row->username,
                'ip_address' => $row->framedipaddress,
                'interface' => '<pppoe-' . $row->username . '>',
                'router' => $srv ? ($srv->name ?: $srv->ip) : $row->nasipaddress,
                'mac_address' => $row->callingstationid,
                'phone' => $row->phone ?? '-',
                'uptime_seconds' => (int) $row->up_sec,
                'download_bytes' => (int) $dlBytes,
                'upload_bytes' => (int) $ulBytes,
                'networks_count' => $uniqueNetworks->count(),
                'remote_ips_count' => $uniqueIps->count(),
                'peak_download_kbps' => $dlKbps,
                'peak_upload_kbps' => $ulKbps,
                'sample' => [
                    'time' => $nowLabel,
                    'download_kbps' => $dlKbps,
                    'upload_kbps' => $ulKbps,
                ],
                'connections' => $connections,
            ],
        ]);
    }

    private function findMikrotikServer(string $nasIp): ?object
    {
        if (! Schema::hasTable('mikrotik_servers')) {
            return null;
        }

        $servers = DB::table('mikrotik_servers')
            ->where('is_active', 1)
            ->orderBy('id')
            ->get();

        if ($servers->isEmpty()) {
            return null;
        }

        if ($nasIp !== '') {
            foreach ($servers as$srv) {
                if ((string) $srv->ip ===$nasIp) {
                    return $srv;
                }
            }

            if (Schema::hasTable('nas')) {
                $nas = DB::table('nas')->where('nasname',$nasIp)->first();
                if ($nas && ! empty($nas->shortname)) {
                    foreach ($servers as$srv) {
                        if ((string) $srv->name === (string)$nas->shortname) {
                            return $srv;
                        }
                    }
                }
            }
        }

        return $servers->firstWhere('ip', '103.166.24.17') ?? $servers->first();
    }

    private function buildAsConnections(array $conns, float $dlKbps, float $ulKbps): array
    {
        $grouped = [];
        $ipItems = [];

        foreach (array_slice($conns, 0, 120) as $c) {
            $dst = (string) ($c['_remote_ip'] ?? explode(':', (string) ($c['dst-address'] ?? ''))[0]);
            if (
                $dst === '' ||
                ! filter_var($dst, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) ||
                preg_match('/^100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\./', $dst)
            ) {
                continue;
            }

            $prefix = preg_replace('/\.\d+$/', '.0/24', $dst);
            [$asn, $org, $region] = $this->lookupAsnInfo($dst, $prefix);

            $origBytes = (float) ($c['orig-bytes'] ?? 0);
            $replBytes = (float) ($c['repl-bytes'] ?? 0);
            $wDl = max($replBytes, 1.0);
            $wUl = max($origBytes, 1.0);

            if (! isset($ipItems[$dst])) {
                $ipItems[$dst] = [
                    'ip' => $dst,
                    'as_number' => $asn,
                    'network' => $org,
                    'region' => $region,
                    'bgp_prefix' => $prefix,
                    'weight_dl' => $wDl,
                    'weight_ul' => $wUl,
                ];
            } else {
                $ipItems[$dst]['weight_dl'] += $wDl;
                $ipItems[$dst]['weight_ul'] += $wUl;
            }

            if (! isset($grouped[$asn])) {
                $grouped[$asn] = [
                    'as_number' => $asn,
                    'network' => $org,
                    'region' => $region,
                    'remote_ip' => $dst,
                    'bgp_prefix' => $prefix,
                    'ips' => [$dst],
                    'ip_rates' => [],
                    'weight_dl' => $wDl,
                    'weight_ul' => $wUl,
                ];
            } else {
                if (! in_array($dst, $grouped[$asn]['ips'], true)) {
                    $grouped[$asn]['ips'][] = $dst;
                }
                $grouped[$asn]['weight_dl'] += $wDl;
                $grouped[$asn]['weight_ul'] += $wUl;
            }
        }

        if (empty($grouped)) {
            return [];
        }

        $totalWeightDl = max(array_sum(array_column($grouped, 'weight_dl')), 1.0);
        $totalWeightUl = max(array_sum(array_column($grouped, 'weight_ul')), 1.0);

        $ipRateMap = [];
        foreach ($ipItems as $ip => $item) {
            $ipRateMap[$ip] = [
                'ip' => $ip,
                'as_number' => $item['as_number'],
                'network' => $item['network'],
                'region' => $item['region'],
                'bgp_prefix' => $item['bgp_prefix'],
                'download_kbps' => round(($item['weight_dl'] / $totalWeightDl) * $dlKbps, 3),
                'upload_kbps' => round(($item['weight_ul'] / $totalWeightUl) * $ulKbps, 3),
            ];
        }

        $rows = [];
        foreach ($grouped as $asn => $g) {
            $ipsList = [];
            foreach ($g['ips'] as $ip) {
                if (isset($ipRateMap[$ip])) {
                    $ipsList[] = $ipRateMap[$ip];
                }
            }
            $rows[] = [
                'as_number' => $g['as_number'],
                'network' => $g['network'],
                'region' => $g['region'],
                'remote_ip' => $g['remote_ip'],
                'bgp_prefix' => $g['bgp_prefix'],
                'ip_count' => count($ipsList),
                'ips' => $ipsList,
                'download_kbps' => round(($g['weight_dl'] / $totalWeightDl) * $dlKbps, 2),
                'upload_kbps' => round(($g['weight_ul'] / $totalWeightUl) * $ulKbps, 2),
                'share_pct' => 0.0,
            ];
        }

        usort($rows, fn ($a, $b) => ($b['download_kbps'] + $b['upload_kbps']) <=> ($a['download_kbps'] + $a['upload_kbps']));

        return $rows;
    }
    private function lookupAsnInfo(string $ip, string $prefix): array
    {
        $cacheKey = 'asn_ip_v2_' . md5($ip);
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && count($cached) === 3) {
            return $cached;
        }

        $ctx = stream_context_create([
            'http' => [
                'timeout' => 2.0,
                'header' => "User-Agent: ISP-Portal-Traffic-Monitor/1.0\r\nAccept: application/json\r\n",
            ],
        ]);

        $rawInfo = @file_get_contents('https://ipinfo.io/' . urlencode($ip) . '/json', false, $ctx);
        if ($rawInfo) {
            $info = json_decode($rawInfo, true);
            $orgRaw = (string) ($info['org'] ?? '');
            $country = strtoupper(trim((string) ($info['country'] ?? 'NET')));
            if (preg_match('/^(AS\d+)\s*(.*)$/', $orgRaw, $m)) {
                $asn = $m[1];
                $orgName = trim($m[2]) !== '' ? trim($m[2]) : $asn;
                $res = [$asn, $orgName, $country ?: 'NET'];
                Cache::put($cacheKey, $res, now()->addHours(24));
                return $res;
            }
        }

        $rawApi = @file_get_contents('http://ip-api.com/json/' . urlencode($ip) . '?fields=status,as,org,countryCode', false, $ctx);
        if ($rawApi) {
            $j = json_decode($rawApi, true);
            if (($j['status'] ?? '') === 'success' && ! empty($j['as'])) {
                if (preg_match('/^(AS\d+)\s*(.*)$/', (string) $j['as'], $m)) {
                    $asn = $m[1];
                    $orgName = trim($m[2]) !== '' ? trim($m[2]) : trim((string) ($j['org'] ?? $asn));
                    $country = strtoupper(trim((string) ($j['countryCode'] ?? 'NET')));
                    $res = [$asn, $orgName, $country ?: 'NET'];
                    Cache::put($cacheKey, $res, now()->addHours(24));
                    return $res;
                }
            }
        }

        return ['AS-UNKNOWN', 'Remote IP (' . $ip . ')', 'NET'];
    }
}
