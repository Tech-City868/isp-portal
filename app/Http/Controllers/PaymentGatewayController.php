<?php

namespace App\Http\Controllers;

use App\Services\Bkash;
use App\Services\Gateways;
use App\Services\Nagad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class PaymentGatewayController extends Controller
{
    private const FIELDS = [
        'bkash' => ['app_key', 'app_secret', 'username', 'password'],
        'nagad' => ['merchant_id', 'merchant_number', 'pg_public_key', 'merchant_private_key'],
    ];
    private const REQUIRED = [
        'bkash' => ['app_key', 'app_secret', 'username', 'password'],
        'nagad' => ['merchant_id', 'pg_public_key', 'merchant_private_key'],
    ];

    public function index(string $gateway = 'bkash')
    {
        abort_unless(isset(self::FIELDS[$gateway]), 404);
        $row = Gateways::row($gateway);
        $saved = array_keys(array_filter(Gateways::creds($gateway)));

        return view('gateways.index', ['gateway' => $gateway, 'row' => $row, 'saved' => $saved, 'fields' => self::FIELDS[$gateway]]);
    }

    public function save(Request $request, string $gateway)
    {
        abort_unless(isset(self::FIELDS[$gateway]), 404);

        $rules = [
            'mode' => ['required', 'in:sandbox,live'], 'is_enabled' => ['required', 'in:0,1'],
            'activation_date' => ['nullable', 'date'], 'expiry_date' => ['nullable', 'date', 'after_or_equal:activation_date'],
        ];
        foreach (self::FIELDS[$gateway] as $f) {
            $rules[$f] = ['nullable', 'string', 'max:5000'];
        }
        $d = $request->validate($rules);

        $creds = Gateways::creds($gateway);
        foreach (self::FIELDS[$gateway] as $f) {
            $v = trim((string) ($d[$f] ?? ''));
            if ($v !== '') {
                $creds[$f] = $v;
            }
        }

        $enabled = $d['is_enabled'] === '1';
        if ($enabled) {
            foreach (self::REQUIRED[$gateway] as $f) {
                if (empty($creds[$f])) {
                    return back()->withErrors(['creds' => 'Enable korte hole credential puro dite hobe (' . $f . ' nai).'])->withInput();
                }
            }
        }

        DB::table('payment_gateways')->updateOrInsert(['gateway' => $gateway], [
            'mode' => $d['mode'], 'is_enabled' => $enabled,
            'for_customer' => $request->boolean('for_customer'), 'for_reseller' => $request->boolean('for_reseller'),
            'activation_date' => $d['activation_date'] ?? today()->toDateString(), 'expiry_date' => $d['expiry_date'] ?? null,
            'credentials' => Crypt::encryptString(json_encode($creds)), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('success', ucfirst($gateway) . ' setting save hoyeche. "Test connection" diye check koro.');
    }

    public function test(Request $request, string $gateway)
    {
        abort_unless(isset(self::FIELDS[$gateway]), 404);
        [$ok, $msg] = $gateway === 'bkash' ? Bkash::test() : Nagad::test($request->ip());

        return back()->with($ok ? 'success' : 'error', $msg);
    }
}
