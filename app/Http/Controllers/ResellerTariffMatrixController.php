<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Reseller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResellerTariffMatrixController extends Controller
{
    public function index()
    {
        $packages = Package::orderBy('price')->get(['id', 'name', 'price', 'download_mbps']);
        $resellers = Reseller::orderBy('name')->get(['id', 'name']);
        $rates = DB::table('reseller_tariffs')->get()->mapWithKeys(fn ($t) => [$t->reseller_id . '-' . $t->package_id => $t->monthly_rate]);

        return view('tariff.matrix', compact('packages', 'resellers', 'rates'));
    }

    public function save(Request $request)
    {
        $d = $request->validate(['rate' => ['array'], 'rate.*' => ['array'], 'rate.*.*' => ['nullable', 'numeric', 'min:0', 'max:1000000']]);
        $rid = Reseller::pluck('id')->flip();
        $pid = Package::pluck('id')->flip();
        $n = 0;

        foreach (($d['rate'] ?? []) as $r => $row) {
            foreach ($row as $p => $v) {
                if ($v === null || $v === '' || ! isset($rid[$r]) || ! isset($pid[$p])) {
                    continue;
                }
                DB::table('reseller_tariffs')->updateOrInsert(
                    ['reseller_id' => (int) $r, 'package_id' => (int) $p],
                    ['monthly_rate' => round((float) $v, 2), 'updated_at' => now(), 'created_at' => now()]
                );
                $n++;
            }
        }

        return back()->with('success', "{$n} ta tariff save hoyeche. (Faka ghor ager moto thakbe, kono tariff muchbe na.)");
    }
}
