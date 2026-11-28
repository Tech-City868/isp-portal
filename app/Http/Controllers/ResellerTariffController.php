<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Reseller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResellerTariffController extends Controller
{
    public function edit(Reseller $reseller)
    {
        $packages = Package::orderBy('price')->get();
        $rates = DB::table('reseller_tariffs')->where('reseller_id', $reseller->id)->pluck('monthly_rate', 'package_id');
        return view('resellers.tariff', compact('reseller', 'packages', 'rates'));
    }

    public function update(Request $request, Reseller $reseller)
    {
        $request->validate([
            'rates' => ['array'],
            'rates.*' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ]);

        DB::transaction(function () use ($request, $reseller) {
            foreach (Package::pluck('id') as $pid) {
                $v = $request->input("rates.$pid");
                if ($v === null || $v === '') {
                    DB::table('reseller_tariffs')->where('reseller_id', $reseller->id)->where('package_id', $pid)->delete();
                    continue;
                }
                DB::table('reseller_tariffs')->updateOrInsert(
                    ['reseller_id' => $reseller->id, 'package_id' => $pid],
                    ['monthly_rate' => $v, 'updated_at' => now(), 'created_at' => now()]
                );
            }
        });

        return redirect()->route('resellers.tariff', $reseller)
            ->with('success', 'Tariff save hoyeche. Notun rate agami daily charge theke kaj korbe.');
    }
}
