<?php

namespace App\Http\Controllers;

use App\Jobs\PollRouter;
use App\Services\Mikrotik;
use App\Services\RouterSync;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class MikrotikServerController extends Controller
{
    private function rules(?int $id = null): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('mikrotik_servers', 'name')->ignore($id)],
            'ip' => ['required', 'ip', Rule::unique('mikrotik_servers', 'ip')->ignore($id)],
            'api_port' => ['required', 'integer', 'between:1,65535'],
            'api_username' => [$id ? 'nullable' : 'required', 'string', 'max:64'],
            'api_password' => [$id ? 'nullable' : 'required', 'string', 'max:128'],
            'api_timeout' => ['required', 'integer', 'between:2,30'],
            'template_profile' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function index()
    {
        $servers = DB::table('mikrotik_servers')->orderBy('name')->get();
        $seen = DB::table('radacct')->groupBy('nasipaddress')->selectRaw('nasipaddress as ip, SUM(acctstoptime IS NULL) as open_n')->get()->keyBy('ip');
        $clients = DB::table('customers')->whereNotNull('router')->groupBy('router')->selectRaw('router, COUNT(*) as n')->pluck('n', 'router');
        $errCount = DB::table('customers')->whereNotNull('router_sync_error')->groupBy('router')->selectRaw('router, COUNT(*) as n')->pluck('n', 'router');
        $syncErrors = DB::table('customers')->whereNotNull('router_sync_error')->orderByDesc('id')->limit(15)->get(['name', 'pppoe_username', 'router', 'router_sync_error']);
        $pending = Schema::hasTable('jobs') ? DB::table('jobs')->count() : null;
        $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;

        return view('mikrotik.servers', compact('servers', 'seen', 'clients', 'errCount', 'syncErrors', 'pending', 'failed'));
    }

    public function store(Request $request)
    {
        $d = $request->validate($this->rules());
        $d['api_password'] = Crypt::encryptString($d['api_password']);
        $d['api_ssl'] = $request->boolean('api_ssl');
        $d['template_profile'] = ($d['template_profile'] ?? '') !== '' ? $d['template_profile'] : 'default';
        $id = DB::table('mikrotik_servers')->insertGetId($d + ['is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        [$ok, $msg] = Mikrotik::test($id);
        return back()->with($ok ? 'success' : 'error', $ok ? "Server add hoyeche, connected: {$msg}" : "Server add hoyeche kintu connect hoyni: {$msg}");
    }

    public function update(Request $request, int $id)
    {
        $s = DB::table('mikrotik_servers')->where('id', $id)->first();
        abort_unless($s, 404);
        $d = $request->validate($this->rules($id));

        if (($d['api_password'] ?? '') !== '') {
            $d['api_password'] = Crypt::encryptString($d['api_password']);
        } else {
            unset($d['api_password']);
        }
        if (($d['api_username'] ?? '') === '') {
            unset($d['api_username']);
        }
        $d['api_ssl'] = $request->boolean('api_ssl');
        $d['template_profile'] = ($d['template_profile'] ?? '') !== '' ? $d['template_profile'] : 'default';

        DB::transaction(function () use ($d, $id, $s) {
            DB::table('mikrotik_servers')->where('id', $id)->update($d + ['updated_at' => now()]);
            if ($d['name'] !== $s->name) {
                DB::table('customers')->where('router', $s->name)->update(['router' => $d['name']]);
            }
        });

        return back()->with('success', 'Update hoyeche.');
    }

    public function toggle(int $id)
    {
        $s = DB::table('mikrotik_servers')->where('id', $id)->first();
        abort_unless($s, 404);
        DB::table('mikrotik_servers')->where('id', $id)->update(['is_active' => ! $s->is_active, 'updated_at' => now()]);

        return back()->with('success', $s->name . ($s->is_active ? ' bondho kora hoyeche (sync/poll hobe na).' : ' chalu kora hoyeche.'));
    }

    public function test(int $id)
    {
        [$ok, $msg] = Mikrotik::test($id);
        return back()->with($ok ? 'success' : 'error', $ok ? "Connected: {$msg}" : "Connect hoyni: {$msg}");
    }

    public function sync(int $id)
    {
        $n = RouterSync::queueAll($id);
        return back()->with($n ? 'success' : 'error', $n ? "{$n} ta client queue e dewa hoyeche." : 'Ei server e kono client nai ba server inactive.');
    }

    public function poll(int $id)
    {
        PollRouter::dispatch($id)->onQueue('router');
        return back()->with('success', 'Poll queue e dewa hoyeche. Kichukkhon pore Online page dekho.');
    }

    public function destroy(int $id)
    {
        $s = DB::table('mikrotik_servers')->where('id', $id)->first();
        abort_unless($s, 404);

        $used = DB::table('customers')->where('router', $s->name)->count();
        if ($used > 0) {
            return back()->with('error', "Delete kora jabe na: {$used} ta client ei server e ache. Age Bulk 'Migrate to another server' diye soriye nao.");
        }

        DB::table('mikrotik_servers')->where('id', $id)->delete();
        return back()->with('success', 'Server delete hoyeche.');
    }

    public function script(int $id)
    {
        $s = DB::table('mikrotik_servers')->where('id', $id)->first();
        abort_unless($s, 404);

        $ip = config('isp.radius_ip') ?: 'YOUR_SERVER_IP';
        $api = "/user group add name=portal-api policy=read,write,api,ppp,sensitive,test\n"
            . "/user add name=portalapi group=portal-api password=EKTA_STRONG_PASSWORD address={$ip}/32\n"
            . "/ip firewall filter add chain=input protocol=tcp dst-port={$s->api_port} src-address={$ip} action=accept comment=\"portal API\" place-before=0\n";

        return view('mikrotik.script', compact('s', 'api', 'ip'));
    }

    public function restart()
    {
        return back()->with('error', 'FreeRADIUS ar use hoy na. Router sync ekhon MikroTik API diye (queue).');
    }
}
