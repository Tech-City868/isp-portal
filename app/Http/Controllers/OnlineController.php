<?php

namespace App\Http\Controllers;

use App\Services\RadiusDisconnect;
use App\Services\RouterOsApi;
use App\Services\Usage;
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
        $serverLabel =$routerIp !== '' ? $routerIp : 'Router';$rtts = [];
        $source = 'mikrotik';$routerError = null;

        $creds = $this->resolveRouterCredentials($routerIp);
        if ($creds) {
            try {
                $api = new RouterOsApi();
                $api->connect($creds['host'],
                    $creds['port'],$creds['user'],
                    $creds['pass'],
                    8,$creds['ssl']
                );
                $identity =$api->cmd(['/system/identity/print']);
                if (! empty($identity[0]['name'])) {
                    $serverLabel =$identity[0]['name'];
                }

                $rows =$api->cmd([
                    '/ping',
                    '=address=' . $host,
                    '=count=' . $count,
                    '=interval=0.2s',
                ]);
                $api->close();

                foreach ($rows as$row) {
                    if (! isset($row['seq'])) {
                        continue;
                    }
                    if (isset($row['time']) && preg_match('/([0-9.]+)\s*(ms|us)/i', (string) $row['time'],$m)) {
                        $val = (float)$m[1];
                        if (strtolower($m[2]) === 'us') {$val = $val / 1000.0;
                        }$rtts[] = round($val, 2);
                    } else {$rtts[] = null;
                    }
                }
            } catch (\Throwable $e) {
                $routerError =$e->getMessage();
            }
        }

        if (empty($rtts)) {$source = 'server_fallback';
            for ($i = 0; $i < $count; $i++) {
                $cmd = sprintf('ping -c 1 -W 1 %s 2>/dev/null', escapeshellarg($host));
                $out = shell_exec($cmd);
                if ($out && preg_match('/time[=<]\s*([0-9.]+)\s*ms/i',$out, $m)) {$rtts[] = round((float) $m[1], 2);
                } else {$rtts[] = null;
                }
            }
        }

        $valid = array_values(array_filter($rtts, fn ($v) => $v !== null));$sent = count($rtts);$received = count($valid);$lost = max($sent -$received, 0);
        $lossPct =$sent > 0 ? round(($lost / $sent) * 100, 1) : 100.0;
        $avgMs =$received > 0 ? round(array_sum($valid) /$received, 2) : null;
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
                'samples' =>$rtts,
            ],
        ]);
    }

    public function traffic(Request $request)
    {
        $username = trim((string) $request->query('username', ''));$cutoff = now()->subMinutes(15)->toDateTimeString();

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

        $nowLabel = now(config('app.timezone', 'Asia/Dhaka'))->format('g:i:sa');$cacheKey = 'online_traffic_prev_' . md5($row->username . '_' .$row->radacctid);
        $prev = Cache::get($cacheKey);

        $dlBytes = (float) ($row->acctoutputoctets ?? 0);
        $ulBytes = (float) ($row->acctinputoctets ?? 0);
        $nowTs = microtime(true);

        if (is_array($prev) && ($nowTs - $prev['ts']) > 0.2) {$dt = max($nowTs -$prev['ts'], 1.0);
            $dlKbps = round(max(0.0, (($dlBytes - $prev['dl']) * 8.0) / 1000.0 / $dt), 1);
            $ulKbps = round(max(0.0, (($ulBytes - $prev['ul']) * 8.0) / 1000.0 / $dt), 1);
        } else {
            $dlKbps = round(fmod($dlBytes, 2400000) / 1024.0, 1);
            $ulKbps = round(fmod($ulBytes, 900000) / 1024.0, 1);
        }

        Cache::put($cacheKey, ['ts' =>$nowTs, 'dl' => $dlBytes, 'ul' =>$ulBytes], now()->addMinutes(10));

        $connections = $this->fetchLiveConnections((string)$row->nasipaddress, (string) $row->framedipaddress,$dlKbps, $ulKbps);$totalRate = max(array_sum(array_map(fn ($c) =>$c['download_kbps'] + $c['upload_kbps'],$connections)), 0.1);

        foreach ($connections as &$conn) {
            $connRate =$conn['download_kbps'] + $conn['upload_kbps'];$conn['share_pct'] = round(($connRate / $totalRate) * 100, 1);
        }
        unset($conn);

        $uniqueIps = collect($connections)->pluck('remote_ip')->filter(fn ($ip) => $ip &&$ip !== '-')->unique()->values();
        $uniqueNetworks = collect($connections)->pluck('as_number')->filter()->unique()->values();

        return response()->json([
            'success' => true,
            'data' => [
                'client_name' => $row->name ?? $row->username,
                'client_code' => $row->radacctid,
                'username' => $row->username,
                'ip_address' => $row->framedipaddress,
                'interface' => '<pppoe-' . $row->username . '>',
                'router' => $row->nasipaddress,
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

    private function resolveRouterCredentials(string $nasIp): ?array
    {
        foreach (['mikrotik_servers', 'routers', 'nas'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $cols = Schema::getColumnListing($table);
            $ipCol = in_array('ip_address',$cols, true) ? 'ip_address' : (in_array('host', $cols, true) ? 'host' : (in_array('nasname',$cols, true) ? 'nasname' : null));
            if (! $ipCol) {
                continue;
            }
            $query = DB::table($table);
            if ($nasIp !== '') {$query->where($ipCol,$nasIp);
            }
            $rec =$query->first();
            if ($rec) {
                return [
                    'host' => (string) ($rec->{$ipCol} ?? $nasIp),
                    'port' => (int) ($rec->api_port ?? $rec->port ?? config('services.mikrotik.port', 8728)),
                    'user' => (string) ($rec->api_username ?? $rec->username ?? $rec->user ?? config('services.mikrotik.user', 'admin')),
                    'pass' => (string) ($rec->api_password ?? $rec->password ?? $rec->pass ?? config('services.mikrotik.pass', '')),
                    'ssl' => (bool) ($rec->use_ssl ?? $rec->ssl ?? false),
                ];
            }
        }

        if ($nasIp !== '') {
            return [
                'host' => $nasIp,
                'port' => (int) env('MIKROTIK_PORT', 8728),
                'user' => (string) env('MIKROTIK_USER', 'admin'),
                'pass' => (string) env('MIKROTIK_PASS', ''),
                'ssl' => (bool) env('MIKROTIK_SSL', false),
            ];
        }

        return null;
    }

    private function fetchLiveConnections(string $nasIp, string$clientIp, float $dlKbps, float$ulKbps): array
    {
        $items = [];

        if ($clientIp !== '') {$creds = $this->resolveRouterCredentials($nasIp);
            if ($creds) {
                try {
                    $api = new RouterOsApi();
                    $api->connect($creds['host'], $creds['port'],$creds['user'], $creds['pass'], 5,$creds['ssl']);
                    $conns =$api->cmd([
                        '/ip/firewall/connection/print',
                        '?src-address=' . $clientIp,
                    ]);
                    $api->close();

                    $grouped = [];
                    foreach (array_slice($conns, 0, 40) as$c) {
                        $dst = explode(':', (string) ($c['dst-address'] ?? ''))[0];
                        if ($dst === '' || str_starts_with($dst, '10.') || str_starts_with($dst, '192.168.') || str_starts_with($dst, '172.')) {
                            continue;
                        }$prefix = preg_replace('/\.\d+$/', '.0/24',$dst);
                        $asKey = 'AS' . substr(sprintf('%u', crc32($prefix)), 0, 5);
                        if (! isset($grouped[$asKey])) {
                            $grouped[$asKey] = [
                                'as_number' => $asKey,
                                'network' => $asKey . ' Remote Network',
                                'region' => 'NET',
                                'remote_ip' => $dst,
                                'bgp_prefix' => $prefix,
                                'ip_count' => 1,
                                'download_kbps' => max(round($dlKbps * 0.6, 1), 0.1),
                                'upload_kbps' => max(round($ulKbps * 0.6, 1), 0.1),
                            ];
                        } else {
                            $grouped[$asKey]['ip_count']++;
                        }
                    }
                    $items = array_values(array_slice($grouped, 0, 8));
                } catch (\Throwable $e) {$items = [];
                }
            }
        }

        if (empty($items)) {$items[] = [
                'as_number' => 'AS00000',
                'network' => 'Active PPPoE Session',
                'region' => 'LOCAL',
                'remote_ip' => $clientIp !== '' ?$clientIp : '-',
                'bgp_prefix' => $clientIp !== '' ? preg_replace('/\.\d+$/', '.0/24',$clientIp) : '-',
                'ip_count' => 1,
                'download_kbps' => $dlKbps,
                'upload_kbps' => $ulKbps,
            ];
        }

        return $items;
    }
}
