<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Lookup;
use App\Models\Package;
use App\Services\ImportParser;
use App\Services\InvoiceMaker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ImportController extends Controller
{
    private array $codes = [];
    private int $seq = 0;
    private array $lk = [];

    public function index(Request $request, string $kind)
    {
        $batches = DB::table('import_batches')->orderByDesc('id')->limit(10)->get();
        return view('import.index', compact('kind', 'batches'));
    }

    public function template()
    {
        $csv = "username,password,name,phone,package,monthly_bill,billing_day,email,address,zone,sub_zone,client_type,connection_type,protocol,billing_status,district,upazila,router,connection_date,mac,remarks,device,status,waiver,remote_address\n"
            . "karim01,123456,Karim Uddin,01711223344,Family 700-30M,,10,,Mirpur 10,Mirpur,Block A,Home,Fiber,PPPOE,Active,Dhaka,,Router 1,2026-01-15,,,ONU,active,,\n";

        return response($csv, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="client-import-template.csv"']);
    }

    public function upload(Request $request)
    {
        $kind = $request->input('kind') === 'csv' ? 'csv' : 'secrets';
        $request->validate(['file' => ['nullable', 'file', 'max:5120'], 'paste' => ['nullable', 'string', 'max:3000000']]);

        if ($request->hasFile('file')) {
            $ext = strtolower($request->file('file')->getClientOriginalExtension());
            if (! in_array($ext, ['rsc', 'txt', 'csv', 'rif', ''], true)) {
                return back()->with('error', 'Shudhu .rsc / .txt / .csv file dao.');
            }
            $text = (string) file_get_contents($request->file('file')->getRealPath());
            $name = $request->file('file')->getClientOriginalName();
        } else {
            $text = (string) $request->input('paste', '');
            $name = 'paste';
        }
        if (trim($text) === '') {
            return back()->with('error', 'File ba paste kora text dao.');
        }

        $rows = $kind === 'csv' ? ImportParser::parseCsv($text) : ImportParser::parseSecrets($text);
        if (! $rows) {
            return back()->with('error', $kind === 'csv' ? 'CSV te "username" column paoa jayni ba kono row nai.' : 'Kono PPPoE secret paoa jayni (/ppp secret add ... line lagbe).');
        }
        if (count($rows) > 5000) {
            return back()->with('error', 'Ekbare max 5000 ta. File bhaag kore dao.');
        }

        $id = DB::table('import_batches')->insertGetId([
            'kind' => $kind, 'filename' => mb_substr($name, 0, 200), 'total' => count($rows), 'status' => 'new',
            'created_by' => auth()->user()->name, 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (array_chunk($rows, 500, true) as $chunk) {
            $ins = [];
            foreach ($chunk as $i => $x) {
                $ins[] = ['batch_id' => $id, 'row_no' => $i + 1, 'data' => json_encode($x, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE), 'status' => 'pending'];
            }
            DB::table('import_rows')->insert($ins);
        }

        return redirect()->route('import.show', $id);
    }

    public function fetch(Request $request)
    {
        @set_time_limit(180);
        $d = $request->validate(['server_id' => ['required', 'exists:mikrotik_servers,id']]);
        $srv = DB::table('mikrotik_servers')->where('id', $d['server_id'])->first();

        try {
            $rows = \App\Services\Mikrotik::secretRows(\App\Services\Mikrotik::secrets($srv), $srv->name);
        } catch (\Throwable $e) {
            return back()->with('error', 'Router theke data ana jayni: ' . $e->getMessage());
        }
        if (! $rows) {
            return back()->with('error', 'Router e kono PPPoE secret paoa jayni.');
        }

        $id = DB::table('import_batches')->insertGetId([
            'kind' => 'secrets', 'filename' => mb_substr('router: ' . $srv->name, 0, 200), 'total' => count($rows), 'status' => 'new',
            'created_by' => auth()->user()->name, 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (array_chunk($rows, 500, true) as $chunk) {
            $ins = [];
            foreach ($chunk as $i => $x) {
                $ins[] = ['batch_id' => $id, 'row_no' => $i + 1, 'data' => json_encode($x, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE), 'status' => 'pending'];
            }
            DB::table('import_rows')->insert($ins);
        }

        return redirect()->route('import.show', $id);
    }

    public function show(int $id)
    {
        $batch = DB::table('import_batches')->where('id', $id)->first();
        abort_unless($batch, 404);
        $packages = Package::orderBy('price')->get(['id', 'name', 'price']);

        $data = ['batch' => $batch, 'packages' => $packages];

        if ($batch->status === 'new') {
            $rows = DB::table('import_rows')->where('batch_id', $id)->orderBy('id')->get(['row_no', 'data']);
            $keys = [];
            $names = [];
            $problems = 0;
            $sample = [];
            foreach ($rows as $r) {
                $x = json_decode($r->data, true) ?: [];
                $k = (string) ($x['pkg_key'] ?? '');
                $keys[$k] = ($keys[$k] ?? 0) + 1;
                $names[] = (string) ($x['username'] ?? '');
                if (ImportParser::problem($x, $batch->kind)) {
                    $problems++;
                }
                if (count($sample) < 15) {
                    $sample[] = $x;
                }
            }
            $exist = 0;
            foreach (array_chunk($names, 1000) as $ch) {
                $exist += Customer::whereIn('pppoe_username', $ch)->count();
            }
            $data += [
                'keys' => $keys, 'problems' => $problems, 'exist' => $exist, 'sample' => $sample,
                'servers' => \App\Services\ServerList::names(),
                'guess' => collect($keys)->mapWithKeys(fn ($n, $k) => [$k => ImportParser::guess($k, $packages)])->all(),
            ];
        } else {
            $data['bad'] = DB::table('import_rows')->where('batch_id', $id)->whereIn('status', ['failed', 'skipped'])->orderBy('id')->limit(300)->get(['row_no', 'data', 'status', 'message']);
        }

        return view('import.show', $data);
    }

    private function nextCode(): string
    {
        do {
            $this->seq++;
            $c = str_pad((string) $this->seq, 4, '0', STR_PAD_LEFT);
        } while (isset($this->codes[$c]));
        $this->codes[$c] = 1;
        return $c;
    }

    /** Lookup khuje, na thakle toiri kore */
    private function lookup(string $type, $name, ?int $parent = null): ?int
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }
        if (! isset($this->lk[$type])) {
            $this->lk[$type] = [];
            foreach (Lookup::where('type', $type)->get(['id', 'name', 'parent_id']) as $l) {
                $this->lk[$type][((int) $l->parent_id) . '|' . mb_strtolower(trim($l->name))] = (int) $l->id;
            }
        }
        $key = ((int) $parent) . '|' . mb_strtolower($name);
        if (! isset($this->lk[$type][$key])) {
            $this->lk[$type][$key] = (int) Lookup::create(['type' => $type, 'name' => $name, 'parent_id' => $parent, 'is_active' => true])->id;
        }
        return $this->lk[$type][$key];
    }

    private function createOne(array $x, array $o): array
    {
        $u = trim((string) ($x['username'] ?? ''));
        if (! preg_match(ImportParser::USERNAME_RE, $u)) {
            return ['failed', 'Username thik na'];
        }
        if (Customer::where('pppoe_username', $u)->exists()) {
            return ['skipped', 'Age-i ache'];
        }

        $key = (string) ($x['pkg_key'] ?? '');
        $pkg = $o['map'][$key] ?? null;
        if (! $pkg) {
            return ['skipped', 'Package map kora nai (' . $key . ')'];
        }

        $pw = (string) ($x['password'] ?? '');
        if ($pw === '') {
            return ['failed', 'Password nai. File e password boshiye abar import koro'];
        }

        $csv = $o['kind'] === 'csv';
        $suspended = ! empty($x['disabled']) || strtolower((string) ($x['status'] ?? '')) === 'suspended';
        $router = trim((string) ($x['router'] ?? ''));

        $data = [
            'customer_code' => $this->nextCode(), 'name' => ($x['name'] ?? '') !== '' ? $x['name'] : $u, 'phone' => (string) ($x['phone'] ?? ''),
            'pppoe_username' => $u, 'pppoe_password' => $pw, 'package_id' => $pkg,
            'router' => $router !== '' ? $router : ($o['router'] ?: null),
            'status' => $suspended ? 'suspended' : 'active',
            'connection_date' => ImportParser::date($x['connection_date'] ?? null) ?: today()->toDateString(),
        ];
        if ($suspended && $csv) {
            $data['suspend_reason'] = 'overdue';
        }
        foreach (['email', 'address', 'nid', 'remarks', 'device'] as $f) {
            if (($x[$f] ?? '') !== '') {
                $data[$f] = $x[$f];
            }
        }
        if (($x['remote_address'] ?? '') !== '') {
            $data['r_address'] = $x['remote_address'];
        }
        if (($x['mac'] ?? '') !== '' && preg_match('/^([0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$/', $x['mac'])) {
            $data['mac_address'] = strtoupper(str_replace('-', ':', $x['mac']));
        }
        if ($exp = ImportParser::date($x['expiry'] ?? null)) {
            $data['expiry_date'] = $exp;
        }
        if (in_array(strtolower((string) ($x['waiver'] ?? '')), ['yes', '1', 'true', 'y'], true)) {
            $data['is_waiver'] = true;
        }
        if (is_numeric($x['monthly_bill'] ?? null) && (float) $x['monthly_bill'] > 0) {
            $data['monthly_bill'] = (float) $x['monthly_bill'];
        }
        $bd = (string) ($x['billing_day'] ?? '');
        if (ctype_digit($bd) && (int) $bd >= 1 && (int) $bd <= 31) {
            $data['billing_day'] = (int) $bd;
        }

        if ($csv) {
            $zone = $this->lookup('zone', $x['zone'] ?? null);
            $district = $this->lookup('district', $x['district'] ?? null);
            $data += [
                'zone_id' => $zone,
                'sub_zone_id' => $this->lookup('sub_zone', $x['sub_zone'] ?? null, $zone),
                'client_type_id' => $this->lookup('client_type', $x['client_type'] ?? null),
                'connection_type_id' => $this->lookup('connection_type', $x['connection_type'] ?? null),
                'protocol_type_id' => $this->lookup('protocol_type', $x['protocol'] ?? null),
                'billing_status_id' => $this->lookup('billing_status', $x['billing_status'] ?? null),
                'district_id' => $district,
                'upazila_id' => $this->lookup('upazila', $x['upazila'] ?? null, $district),
            ];
        }

        try {
            $c = Customer::create($data);
        } catch (\Throwable $e) {
            return ['failed', mb_substr($e->getMessage(), 0, 200)];
        }

        if ($o['bill'] && $c->status === 'active' && ! $c->is_waiver) {
            try {
                InvoiceMaker::forNewClient($c);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return ['created', null];
    }

    public function run(Request $request, int $id)
    {
        @set_time_limit(900);
        @ini_set('memory_limit', '512M');
        \App\Services\RouterSync::$skip = true;

        $batch = DB::table('import_batches')->where('id', $id)->first();
        abort_unless($batch, 404);
        if ($batch->status === 'running') {
            return back()->with('error', 'Import cholche.');
        }

        $d = $request->validate([
            'keys' => ['array'], 'keys.*' => ['nullable', 'string', 'max:200'],
            'pkgs' => ['array'], 'pkgs.*' => ['nullable', 'integer'],
            'router' => ['nullable', 'string', 'max:50'],
        ]);

        $valid = Package::pluck('id')->flip();
        $map = [];
        foreach (($d['keys'] ?? []) as $i => $k) {
            $p = (int) ($d['pkgs'][$i] ?? 0);
            $map[(string) $k] = ($p && isset($valid[$p])) ? $p : null;
        }

        $this->codes = Customer::pluck('customer_code')->filter()->flip()->all();
        $this->seq = (int) (collect(array_keys($this->codes))->filter(fn ($c) => ctype_digit((string) $c))->map(fn ($c) => (int) $c)->max() ?? 0);

        $o = ['map' => $map, 'kind' => $batch->kind, 'router' => (string) ($d['router'] ?? ''), 'bill' => $request->boolean('generate_bill')];
        $cnt = ['created' => (int) $batch->created, 'skipped' => (int) $batch->skipped, 'failed' => (int) $batch->failed];

        DB::table('import_batches')->where('id', $id)->update(['status' => 'running', 'updated_at' => now()]);

        DB::table('import_rows')->where('batch_id', $id)->where('status', 'pending')->orderBy('id')
            ->chunkById(200, function ($rows) use ($o, &$cnt) {
                foreach ($rows as $r) {
                    $x = json_decode($r->data, true) ?: [];
                    [$st, $msg] = $this->createOne($x, $o);
                    $cnt[$st]++;
                    unset($x['password']);
                    DB::table('import_rows')->where('id', $r->id)->update([
                        'status' => $st, 'message' => $msg, 'data' => json_encode($x, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE),
                    ]);
                }
            });

        DB::table('import_batches')->where('id', $id)->update($cnt + ['status' => 'done', 'updated_at' => now()]);

        return redirect()->route('import.show', $id)->with('success', "Import sesh: {$cnt['created']} ta toiri, {$cnt['skipped']} skip, {$cnt['failed']} fail.");
    }
}
