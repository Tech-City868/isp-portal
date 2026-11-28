<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MasterController extends Controller
{
    private function cfg(string $m): array
    {
        $c = config("masters.$m");
        abort_unless($c, 404);
        return $c;
    }

    private function prefix(): string
    {
        return str_starts_with((string) request()->route()?->getName(), 'setup.') ? 'setup' : 'hr';
    }

    private function options(array $cfg): array
    {
        $out = [];
        foreach ($cfg['fields'] as $f) {
            if (($f['type'] ?? '') === 'select') {
                $out[$f['key']] = isset($f['from']) ? DB::table($f['from'])->orderBy('name')->pluck('name', 'id')->all() : ($f['options'] ?? []);
            }
        }
        return $out;
    }

    private function data(Request $request, array $cfg, ?int $id = null): array
    {
        $rules = [];
        foreach ($cfg['fields'] as $f) {
            $rules[$f['key']] = explode('|', $f['rules']);
        }
        $d = $request->validate($rules);
        foreach ($d as $k => $v) {
            $d[$k] = ($v === '' ? null : (is_string($v) ? trim($v) : $v));
        }

        if ($u = $cfg['unique'] ?? null) {
            $dup = DB::table($cfg['table'])->where($u, $d[$u])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists();
            if ($dup) {
                throw ValidationException::withMessages([$u => 'Ei nam age-i ache.']);
            }
        }
        return $d;
    }

    public function index(string $master)
    {
        $cfg = $this->cfg($master);
        $prefix = $this->prefix();
        $items = DB::table($cfg['table'])->orderBy('name')->get();
        $options = $this->options($cfg);
        $counts = [];
        foreach ($cfg['used'] ?? [] as [$t, $c]) {
            foreach (DB::table($t)->whereNotNull($c)->selectRaw("$c as k, COUNT(*) as n")->groupBy($c)->pluck('n', 'k') as $k => $n) {
                $counts[$k] = ($counts[$k] ?? 0) + $n;
            }
        }
        return view('masters.index', compact('master', 'cfg', 'items', 'options', 'counts', 'prefix'));
    }

    public function store(Request $request, string $master)
    {
        $cfg = $this->cfg($master);
        DB::table($cfg['table'])->insert($this->data($request, $cfg) + ['is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('success', 'Add hoyeche.');
    }

    public function update(Request $request, string $master, int $id)
    {
        $cfg = $this->cfg($master);
        DB::table($cfg['table'])->where('id', $id)->update($this->data($request, $cfg, $id) + ['is_active' => $request->boolean('is_active'), 'updated_at' => now()]);
        return back()->with('success', 'Update hoyeche.');
    }

    public function destroy(string $master, int $id)
    {
        $cfg = $this->cfg($master);
        $used = 0;
        foreach ($cfg['used'] ?? [] as [$t, $c]) {
            $used += DB::table($t)->where($c, $id)->count();
        }
        if ($used > 0) {
            return back()->withErrors(['name' => "Delete kora jabe na: {$used} jaygay use hocche. Inactive kore rakho."]);
        }
        DB::table($cfg['table'])->where('id', $id)->delete();
        return back()->with('success', 'Delete hoyeche.');
    }
}
