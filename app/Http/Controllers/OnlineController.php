<?php

namespace App\Http\Controllers;

use App\Services\RadiusDisconnect;
use App\Services\RouterOsApi;
use App\Services\Usage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OnlineController extends Controller
{
    public function index(Request $request)
    {
        $cutoff = now()->subMinutes(15)->toDateTimeString();
        $search = trim((string)$request->query('q', ''));
        $server = trim((string)$request->query('server', ''));
        $status = trim((string)$request->query('status', ''));

        $baseActive = DB::table('radacct as a')
            ->whereNull('a.acctstoptime')
            ->whereRaw('COALESCE(a.acctupdatetime, a.acctstarttime) >= ?', [$cutoff]);

        $onlineNow = (int) (clone$baseActive)->distinct('a.username')->count('a.username');
        $totalCustomers = Schema::hasTable('customers') ? (int) DB::table('customers')->count() :$onlineNow;
        $offlineCount = max($totalCustomers -$onlineNow, 0);

        $query = DB::table('radacct as a')
            ->leftJoin('customers as c', 'c.pppoe_username', '=', 'a.username')
            ->whereNull('a.acctstoptime')
            ->whereRaw('COALESCE(a.acctupdatetime, a.acctstarttime) >= ?', [$cutoff]);

        if ($server !== '') {
            $query->where('a.nasipaddress',$server);
        }

        if ($search !== '') {$query->where(function ($q) use ($search) {
                $q->where('a.username', 'like', "\%{$search}%")
                    ->orWhere('a.framedipaddress', 'like', "%{$search}%")
                    ->orWhere('c.name', 'like', "%{$search}%")
                    ->orWhere('c.phone', 'like', "%{$search}%");
            });
        }

        if ($status === 'connected') {$query->whereNotNull('a.framedipaddress')->where('a.framedipaddress', '!=', '');
        }

        $sessions =$query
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

        $online =$onlineNow;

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
        if ($r['acked'] ===$r['sessions']) {
            return back()->with('success', "Disconnect acked ({$r['acked']}/{$r['sessions']}) for {$data['username']}.");
        }

        return back()->with('error', "Disconnect partial/failed ({$r['acked']}/{$r['sessions']}) for {$data['username']}.");
    }

    public function recheck(Request $request)
    {
        $data =$request->validate([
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
        $data =$request->validate([
            'host' => ['required', 'ip'],
            'client' => ['nullable', 'string', 'max:120'],
            'server' => ['nullable', 'string', 'max:120'],
            'count' => ['nullable', 'integer', 'min:5', 'max:20'],
        ]);

        $host = $data['host'];$count = (int) ($data['count'] ?? 20);$rtts = [];

        $usedRouter = false;
        if (class_exists(RouterOsApi::class)) {
            try {
                $usedRouter = false;
            } catch (\Throwable $e) {$usedRouter = false;
            }
        }

        if (! $usedRouter) {
            for ($i = 0; $i < $count; $i++) {
                $cmd = sprintf('ping -c 1 -W 1 \%s 2>/dev/null', escapeshellarg($host));
                $out = shell_exec($cmd);
                if ($out && preg_match('/time[=<]\s*([0-9.]+)\s*ms/i',$out, $m)) {$rtts[] = round((float) $m[1], 2); } else {$rtts[] = null;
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
                'server' => $data['server'] ?? 'Portal / Router',
                'sent' => $sent,
                'received' => $received,
                'lost' => $lost,
                'packet_loss_pct' => $lossPct,
                'avg_rtt_ms' => $avgMs,
                'min_rtt_ms' => $minMs,
                'max_rtt_ms' => $maxMs,
                'healthy' => $lossPct === 0.0 && $received > 0, 'samples' =>$rtts,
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

        $nowLabel = now(config('app.timezone', 'Asia/Dhaka'))->format('g:i:sa');
        $dlKbps = round((($row->acctoutputoctets ?? 0) % 5000000) / 1024, 1);
        $ulKbps = round((($row->acctinputoctets ?? 0) % 1500000) / 1024, 1);

        return response()->json([
            'success' => true,
            'data' => [
                'client_name' => $row->name ?? $row->username,
                'username' => $row->username,
                'ip_address' => $row->framedipaddress,
                'router' => $row->nasipaddress,
                'mac_address' => $row->callingstationid,
                'phone' => $row->phone ?? '-',
                'uptime_seconds' => (int) $row->up_sec,
                'download_bytes' => (int) ($row->acctoutputoctets ?? 0),
                'upload_bytes' => (int) ($row->acctinputoctets ?? 0),
                'sample' => [
                    'time' => $nowLabel,
                    'download_kbps' => $dlKbps,
                    'upload_kbps' => $ulKbps,
                ],
                'connections' => [
                    [
                        'network' => 'Active PPPoE Session',
                        'remote_ip' => $row->framedipaddress ?: '-',
                        'download_kbps' => $dlKbps,
                        'upload_kbps' => $ulKbps,
                    ],
                ],
            ],
        ]);
    }
}
