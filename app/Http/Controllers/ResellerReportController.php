<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class ResellerReportController extends Controller
{
    public function dailyCharges(Request $request)
    {
        $date = (string) $request->query('date', now()->toDateString());
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = now()->toDateString();
        }

        $rows = DB::table('reseller_charges as c')
            ->join('resellers as r', 'r.id', '=', 'c.reseller_id')
            ->where('c.charge_date', $date)
            ->groupBy('r.id', 'r.name', 'r.balance')
            ->select('r.id', 'r.name', 'r.balance')
            ->selectRaw('COUNT(*) as users, SUM(c.amount) as total')
            ->orderByDesc('total')->get();

        return view('reseller_reports.charges', compact('date', 'rows'));
    }

    public function run(Request $request)
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
        Artisan::call('reseller:charge', ['date' => $data['date']]);

        return redirect()->route('reseller-charges.index', ['date' => $data['date']])
            ->with('success', trim(Artisan::output()));
    }

    public function funding(Request $request)
    {
        $method = $request->query('method');
        $q = trim((string) $request->query('q', ''));

        $base = DB::table('reseller_transactions as t')
            ->join('resellers as r', 'r.id', '=', 't.reseller_id')
            ->where('t.type', 'credit')
            ->when($method, fn ($x) => $x->where('t.method', $method))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->where('r.name', 'like', "%{$q}%")->orWhere('r.phone', 'like', "%{$q}%")->orWhere('t.reference', 'like', "%{$q}%")));

        $total = (clone $base)->sum('t.amount');
        $rows = $base->select('t.*', 'r.name as reseller_name')->orderByDesc('t.id')->paginate(25)->withQueryString();

        return view('reseller_reports.funding', compact('rows', 'total', 'method', 'q'));
    }
}
