<?php

namespace App\Http\Controllers;

use App\Models\Reseller;
use App\Services\ResellerBilling;
use App\Services\Sms;
use App\Services\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ResellerController extends Controller
{
    private function rules(?Reseller $r = null): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20', Rule::unique('resellers', 'phone')->ignore($r?->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('resellers', 'email')->ignore($r?->id)],
            'address' => ['nullable', 'string', 'max:500'],
            'router_id' => ['nullable', 'integer', 'exists:mikrotik_servers,id'],
            'status' => ['required', Rule::in(['active', 'suspended'])],
        ];
    }

    private function routers()
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('mikrotik_servers')) {
            return collect();
        }
        $query = DB::table('mikrotik_servers')->orderBy('id');
        if (\Illuminate\Support\Facades\Schema::hasColumn('mikrotik_servers', 'name')) {
            $query = DB::table('mikrotik_servers')->orderBy('name');
        }
        return $query->get();
    }

    public function index()
    {
        $resellers = Reseller::withCount('customers')->orderByDesc('id')->paginate(20);
        $totalBalance = Reseller::sum('balance');
        return view('resellers.index', compact('resellers', 'totalBalance'));
    }

    public function create()
    {
        return view('resellers.form', [
            'reseller' => new Reseller(['status' => 'active', 'auto_pay' => true]),
            'routers' => $this->routers(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['auto_pay'] = $request->boolean('auto_pay');
        $data['email'] = $data['email'] ?: null;
        $data['router_id'] = ! empty($data['router_id']) ? (int) $data['router_id'] : null;
        $reseller = Reseller::create($data);

        return redirect()->route('resellers.show', $reseller)
            ->with('success', 'Reseller add hoyeche. Ekhon tariff, fund ar portal password dao.');
    }

    public function show(Reseller $reseller)
    {
        $txns = $reseller->transactions()->orderByDesc('id')->paginate(20);
        $dailyTotal = ResellerBilling::dailyTotal($reseller->id);
        $counts = DB::table('customers')->where('reseller_id', $reseller->id)->selectRaw(
            "COUNT(*) as total,
             COALESCE(SUM(status='active'),0) as active,
             COALESCE(SUM(status='suspended'),0) as suspended,
             COALESCE(SUM(reseller_blocked),0) as blocked"
        )->first();
        $daysLeft = $dailyTotal > 0 ? (int) floor(max(0, $reseller->balance) / $dailyTotal) : null;

        return view('resellers.show', compact('reseller', 'txns', 'dailyTotal', 'counts', 'daysLeft'));
    }

    public function edit(Reseller $reseller)
    {
        return view('resellers.form', [
            'reseller' => $reseller,
            'routers' => $this->routers(),
        ]);
    }

    public function update(Request $request, Reseller $reseller)
    {
        $data = $request->validate($this->rules($reseller));
        $data['auto_pay'] = $request->boolean('auto_pay');
        $data['email'] = $data['email'] ?: null;
        $data['router_id'] = ! empty($data['router_id']) ? (int) $data['router_id'] : null;
        $reseller->update($data);

        return redirect()->route('resellers.show', $reseller)->with('success', 'Reseller update hoyeche.');
    }

    public function toggleStatus(Reseller $reseller)
    {
        $nextStatus = $reseller->status === 'active' ? 'suspended' : 'active';
        $reseller->update(['status' => $nextStatus]);

        return back()->with('success', "{$reseller->name} ekhon " . ($nextStatus === 'active' ? 'Enabled (Active)' : 'Disabled (Suspended)') . '.');
    }

    public function impersonate(Request $request, Reseller $reseller)
    {
        $request->session()->regenerate();
        $request->session()->put('reseller_id', $reseller->id);
        $request->session()->put('impersonating_reseller', true);

        return redirect()->route('reseller.dashboard')
            ->with('success', "Admin impersonation active: {$reseller->name} portal e login hoyeche.");
    }

    public function fund(Request $request, Reseller $reseller)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['credit', 'debit'])],
            'amount' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'method' => ['required', Rule::in(['cash', 'bkash', 'nagad', 'rocket', 'bank', 'adjustment'])],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $ref = ($data['reference'] ?? '') !== '' ? $data['reference'] : null;
        $note = ($data['note'] ?? '') !== '' ? $data['note'] : null;
        $by = auth()->user()->name;

        try {
            $txn = $data['type'] === 'credit'
                ? Wallet::credit($reseller->id, (float) $data['amount'], $data['method'], $ref, $note, $by)
                : Wallet::debit($reseller->id, (float) $data['amount'], $data['method'], $ref, $note, $by);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['fund' => $e->getMessage()])->withInput();
        }

        if ($data['type'] === 'credit') {
            try {
                Sms::send(
                    $reseller->phone,
                    sprintf('Fund added: Tk %s. New balance: Tk %s. - %s',
                        number_format((float) $data['amount']), number_format($txn->balance_after), config('sms.company')),
                    'wallet'
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', ($data['type'] === 'credit' ? 'Fund add hoyeche.' : 'Balance theke kata hoyeche.')
            . ' Notun balance: ৳ ' . number_format($txn->balance_after, 2));
    }

    public function portalPassword(Reseller $reseller)
    {
        $pw = (string) random_int(100000, 999999);
        $reseller->forceFill(['password' => Hash::make($pw)])->save();

        return back()->with('success', "Portal password: {$pw} ({$reseller->name}). Eta ekhon-i reseller ke dao, abar dekhano jabe na.");
    }
}
