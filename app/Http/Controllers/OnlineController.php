<?php

namespace App\Http\Controllers;

use App\Services\RadiusDisconnect;
use App\Services\Usage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OnlineController extends Controller
{
public function index()
    {
        $cutoff = now()->subMinutes(15)->toDateTimeString();

        $sessions = DB::table('radacct as a')
            ->leftJoin('customers as c', 'c.pppoe_username', '=', 'a.username')
            ->whereNull('a.acctstoptime')
            ->whereRaw('COALESCE(a.acctupdatetime, a.acctstarttime) >= ?', [$cutoff])
            ->select(
                'a.username',
                'a.nasipaddress',
                'a.framedipaddress',
                'a.acctinputoctets',
                'a.acctoutputoctets',
                'c.name',
                'c.id as customer_id'
            )
            ->selectRaw('COALESCE(TIMESTAMPDIFF(SECOND, a.acctstarttime, NOW()), 0) as up_sec')
            ->orderByDesc('a.acctstarttime')
            ->paginate(30);

        $online = Usage::onlineCount();

        return view('online.index', compact('sessions', 'online'));
    }
    public function disconnect(Request $request)
    {
        $data = $request->validate(['username' => ['required', 'regex:/^[A-Za-z0-9._@-]{1,64}$/']]);
        $r = RadiusDisconnect::user($data['username']);

        if ($r['sessions'] === 0) {
            return back()->with('success', 'Ei user ekhon online na.');
        }
        if ($r['acked'] === $r['sessions']) {
            return back()->with('success', "{$data['username']} disconnect hoyeche ({$r['acked']} session).");
        }
        return back()->withErrors(['disconnect' => 'Disconnect hoyni: ' . implode('; ', $r['messages'])]);
    }

    public function usage(Request $request)
    {
        $month = (string) $request->query('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = now()->format('Y-m');
        }
        $q = trim((string) $request->query('q', ''));

        $start = $month . '-01';
        $end = Carbon::createFromFormat('Y-m-d', $start)->addMonth()->toDateString();

        $rows = DB::table('radacct as a')
            ->leftJoin('customers as c', 'c.pppoe_username', '=', 'a.username')
            ->where('a.acctstarttime', '>=', $start)
            ->where('a.acctstarttime', '<', $end)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('a.username', 'like', "%{$q}%")
                      ->orWhere('c.name', 'like', "%{$q}%")
                      ->orWhere('c.phone', 'like', "%{$q}%");
                });
            })
            ->groupBy('a.username', 'c.name')
            ->select('a.username', 'c.name')
            ->selectRaw('COALESCE(SUM(a.acctoutputoctets),0) as down, COALESCE(SUM(a.acctinputoctets),0) as up, COUNT(*) as sessions')
            ->orderByRaw('(COALESCE(SUM(a.acctoutputoctets),0) + COALESCE(SUM(a.acctinputoctets),0)) DESC')
            ->paginate(30)
            ->withQueryString();

        return view('online.usage', compact('rows', 'month', 'q'));
    }
}
