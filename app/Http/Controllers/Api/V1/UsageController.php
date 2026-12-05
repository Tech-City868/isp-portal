<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class UsageController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $c = $request->attributes->get('customer');
        $u = $c->pppoe_username;
        $days = min(max((int) $request->query('days', 30), 7), 90);
        $from = today()->subDays($days - 1);

        $rows = DB::table('radacct')->where('username', $u)->where('acctstarttime', '>=', $from)
            ->groupBy(DB::raw('DATE(acctstarttime)'))
            ->selectRaw('DATE(acctstarttime) as d, COALESCE(SUM(acctinputoctets), 0) as up, COALESCE(SUM(acctoutputoctets), 0) as down, COALESCE(SUM(acctsessiontime), 0) as secs')
            ->get()->keyBy('d');

        $daily = [];
        for ($i = 0; $i < $days; $i++) {
            $d = $from->copy()->addDays($i)->toDateString();
            $r = $rows[$d] ?? null;
            $daily[] = ['date' => $d, 'download_bytes' => (int) ($r->down ?? 0), 'upload_bytes' => (int) ($r->up ?? 0), 'online_seconds' => (int) ($r->secs ?? 0)];
        }

        $m = DB::table('radacct')->where('username', $u)->where('acctstarttime', '>=', now()->startOfMonth())
            ->selectRaw('COALESCE(SUM(acctinputoctets), 0) as up, COALESCE(SUM(acctoutputoctets), 0) as down')->first();

        $s = DB::table('radacct')->where('username', $u)->whereNull('acctstoptime')->where('acctupdatetime', '>=', now()->subMinutes(15))
            ->orderByDesc('acctstarttime')->first(['framedipaddress', 'acctstarttime']);

        return response()->json(['data' => [
            'online' => (bool) $s,
            'session' => $s ? [
                'ip' => $s->framedipaddress, 'since' => Carbon::parse($s->acctstarttime)->toIso8601String(),
                'uptime_seconds' => (int) Carbon::parse($s->acctstarttime)->diffInSeconds(now(), true),
            ] : null,
            'month' => ['download_bytes' => (int) ($m->down ?? 0), 'upload_bytes' => (int) ($m->up ?? 0)],
            'daily' => $daily,
            'note' => 'Usage router er counter theke andaj, raat 12 ta pare thaka session shuru er din e dhora hoy.',
        ]]);
    }
}
