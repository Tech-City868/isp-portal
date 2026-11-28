<?php

namespace App\Http\Controllers;

use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChartController extends Controller
{
    public function index()
    {
        $map = Ledger::accountMap();
        $bal = Ledger::balances(today()->toDateString());
        $custom = DB::table('accounts')->pluck('id', 'code');

        $rows = [];
        foreach ($map as $code => [$name, $type]) {
            $rows[] = (object) [
                'code' => $code, 'name' => $name, 'type' => $type, 'custom' => $custom[$code] ?? null,
                'derived' => in_array($code, Ledger::DERIVED, true),
                'net' => round(($bal[$code]['dr'] ?? 0) - ($bal[$code]['cr'] ?? 0), 2),
            ];
        }

        return view('accounts.chart', compact('rows'));
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'code' => ['required', 'regex:/^[1-5789]\d{3}$/'],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:asset,liability,equity,revenue,expense'],
        ], ['code.regex' => 'Code 4 digit hote hobe (6 diye shuru kora jabe na, oita expense category r jonno).']);

        if (isset(Ledger::accountMap()[$d['code']])) {
            return back()->withErrors(['code' => 'Ei code age-i ache.'])->withInput();
        }

        DB::table('accounts')->insert($d + ['is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('success', 'Account add hoyeche.');
    }

    public function destroy(int $id)
    {
        $a = DB::table('accounts')->where('id', $id)->first();
        abort_unless($a, 404);

        if (DB::table('journal_lines')->where('account_code', $a->code)->exists()) {
            return back()->withErrors(['code' => 'Ei account e journal entry ache, delete kora jabe na.']);
        }

        DB::table('accounts')->where('id', $id)->delete();
        return back()->with('success', 'Delete hoyeche.');
    }
}
