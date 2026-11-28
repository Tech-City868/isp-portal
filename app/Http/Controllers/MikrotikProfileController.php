<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Services\Mikrotik;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MikrotikProfileController extends Controller
{
    public function index(Request $request)
    {
        $packages = Package::orderBy('price')->get();
        $servers = DB::table('mikrotik_servers')->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $server = ctype_digit((string) $request->query('server')) ? DB::table('mikrotik_servers')->where('id', (int) $request->query('server'))->first() : null;

        $router = [];
        $err = null;
        if ($server) {
            try {
                $api = Mikrotik::connect($server);
                $router = collect($api->cmd(['/ppp/profile/print', '=.proplist=name']))->pluck('name')->all();
                $api->close();
            } catch (\Throwable $e) {
                $err = $e->getMessage();
            }
        }

        return view('mikrotik.profiles', compact('packages', 'servers', 'server', 'router', 'err'));
    }

    public function save(Request $request)
    {
        $d = $request->validate(['profile' => ['array'], 'profile.*' => ['nullable', 'string', 'max:100']]);
        foreach (($d['profile'] ?? []) as $id => $v) {
            $v = trim((string) $v);
            DB::table('packages')->where('id', (int) $id)->update(['mikrotik_profile' => $v !== '' ? $v : null]);
        }
        return back()->with('success', 'Profile mapping save hoyeche.');
    }
}
