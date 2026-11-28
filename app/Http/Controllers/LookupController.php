<?php

namespace App\Http\Controllers;

use App\Models\Lookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LookupController extends Controller
{
    private function cfg(string $type): array
    {
        $c = config("lookups.$type");
        abort_unless($c, 404);
        return $c;
    }

    public function index(Request $request, string $type)
    {
        $cfg = $this->cfg($type);
        $parentType = $cfg['parent'];
        $parentCfg = $parentType ? config("lookups.$parentType") : null;
        $parents = $parentType ? Lookup::where('type', $parentType)->orderBy('name')->get() : collect();
        $filter = $request->query('parent');

        $items = Lookup::with('parent')->where('type', $type)
            ->when($parentType && ctype_digit((string) $filter), fn ($q) => $q->where('parent_id', (int) $filter))
            ->orderBy('name')->paginate(30)->withQueryString();

        $counts = DB::table('customers')->whereNotNull($cfg['column'])
            ->selectRaw($cfg['column'] . ' as k, COUNT(*) as n')->groupBy($cfg['column'])->pluck('n', 'k');

        return view('lookups.index', compact('type', 'cfg', 'parentCfg', 'parents', 'items', 'counts', 'filter'));
    }

    private function validated(Request $request, string $type, ?Lookup $ignore = null): array
    {
        $cfg = $this->cfg($type);
        $rules = ['name' => ['required', 'string', 'max:120']];
        if ($cfg['parent']) {
            $parentType = $cfg['parent'];
            $rules['parent_id'] = ['required', \Illuminate\Validation\Rule::exists('lookups', 'id')->where('type', $parentType)];
        }
        $data = $request->validate($rules);
        $data['parent_id'] = $cfg['parent'] ? (int) $data['parent_id'] : null;
        $data['name'] = trim($data['name']);

        $dup = Lookup::where('type', $type)->where('parent_id', $data['parent_id'])->where('name', $data['name'])
            ->when($ignore, fn ($q) => $q->where('id', '!=', $ignore->id))->exists();
        if ($dup) {
            throw \Illuminate\Validation\ValidationException::withMessages(['name' => 'Ei nam age-i ache.']);
        }

        return $data;
    }

    public function store(Request $request, string $type)
    {
        $data = $this->validated($request, $type);
        Lookup::create($data + ['type' => $type, 'is_active' => true]);
        return back()->with('success', 'Add hoyeche.');
    }

    public function update(Request $request, string $type, Lookup $lookup)
    {
        abort_unless($lookup->type === $type, 404);
        $data = $this->validated($request, $type, $lookup);
        $data['is_active'] = $request->boolean('is_active');
        $lookup->update($data);
        return back()->with('success', 'Update hoyeche.');
    }

    public function destroy(string $type, Lookup $lookup)
    {
        abort_unless($lookup->type === $type, 404);
        $cfg = $this->cfg($type);

        $used = DB::table('customers')->where($cfg['column'], $lookup->id)->count();
        $children = Lookup::where('parent_id', $lookup->id)->count();
        if ($used > 0 || $children > 0) {
            return back()->withErrors(['name' => "Delete kora jabe na: {$used} ta client ar {$children} ta sub-item e use hocche. Inactive kore rakho."]);
        }

        $lookup->delete();
        return back()->with('success', 'Delete hoyeche.');
    }
}
