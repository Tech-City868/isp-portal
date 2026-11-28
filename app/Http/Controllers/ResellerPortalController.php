<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Reseller;
use App\Models\ResellerNotice;
use App\Services\ResellerBilling;
use App\Services\Usage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ResellerPortalController extends Controller
{
    private function me(Request $request): Reseller
    {
        return $request->attributes->get('reseller');
    }

    private function own(Request $request, Customer $customer): Customer
    {
        abort_unless((int) $customer->reseller_id === (int) $this->me($request)->id, 404);
        return $customer;
    }

    private function tariffPackages(Reseller $reseller)
    {
        $ids = DB::table('reseller_tariffs')->where('reseller_id', $reseller->id)->pluck('package_id');
        return Package::whereIn('id', $ids)->orderBy('price')->get();
    }

    private function rates(Reseller $reseller)
    {
        return DB::table('reseller_tariffs')->where('reseller_id', $reseller->id)->pluck('monthly_rate', 'package_id');
    }

    public function showLogin(Request $request)
    {
        if ($request->session()->has('reseller_id')) {
            return redirect()->route('reseller.dashboard');
        }
        return view('reseller.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'max:100'],
        ]);

        $key = 'res-login:' . Str::lower($data['login']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $s = RateLimiter::availableIn($key);
            return back()->withErrors(['login' => "Onek bar chesta hoyeche. {$s} second pore abar try koro."]);
        }

        $r = Reseller::where('phone', $data['login'])->orWhere('email', $data['login'])->first();

        if (! $r || ! $r->password || ! Hash::check($data['password'], $r->password)) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['login' => 'Phone/email ba password thik nai.'])->onlyInput('login');
        }
        if ($r->status !== 'active') {
            return back()->withErrors(['login' => 'Ei account ekhon bondho ache. Admin er sathe jogajog koro.'])->onlyInput('login');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('reseller_id', $r->id);

        return redirect()->route('reseller.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('reseller_id');
        $request->session()->regenerateToken();
        return redirect()->route('reseller.login');
    }

    public function dashboard(Request $request)
    {
        $reseller = $this->me($request);
        $dailyTotal = ResellerBilling::dailyTotal($reseller->id);
        $daysLeft = $dailyTotal > 0 ? (int) floor(max(0, $reseller->balance) / $dailyTotal) : null;

        $counts = DB::table('customers')->where('reseller_id', $reseller->id)->selectRaw(
            "COUNT(*) as total,
             COALESCE(SUM(status='active'),0) as active,
             COALESCE(SUM(status='suspended'),0) as suspended,
             COALESCE(SUM(status='disconnected'),0) as left_c,
             COALESCE(SUM(reseller_blocked),0) as blocked,
             COALESCE(SUM(status='active' AND expiry_date IS NOT NULL AND expiry_date < CURDATE()),0) as expired"
        )->first();

        $online = Usage::openSessions()->whereIn('username', function ($q) use ($reseller) {
            $q->select('pppoe_username')->from('customers')->where('reseller_id', $reseller->id);
        })->distinct()->count('username');

        $raw = DB::table('reseller_charges')->where('reseller_id', $reseller->id)
            ->where('charge_date', '>=', now()->subDays(13)->toDateString())
            ->selectRaw('charge_date as d, SUM(amount) as total')->groupBy('d')->pluck('total', 'd');
        $series = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $series[] = ['label' => $d->format('d/m'), 'value' => (float) ($raw[$d->toDateString()] ?? 0)];
        }

        $notices = ResellerNotice::where('is_active', true)->orderByDesc('id')->limit(5)->get();
        $txns = $reseller->transactions()->orderByDesc('id')->limit(8)->get();

        return view('reseller.dashboard', compact('reseller', 'dailyTotal', 'daysLeft', 'counts', 'online', 'series', 'notices', 'txns'));
    }

    public function ledger(Request $request)
    {
        $reseller = $this->me($request);
        $txns = $reseller->transactions()->orderByDesc('id')->paginate(25);
        return view('reseller.ledger', compact('reseller', 'txns'));
    }

    public function clients(Request $request)
    {
        $reseller = $this->me($request);
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $clients = Customer::with('package')->where('reseller_id', $reseller->id)
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('pppoe_username', 'like', "%{$q}%")))
            ->when($status, fn ($x) => $x->where('status', $status))
            ->when($request->query('expired'), fn ($x) => $x->where('status', 'active')->whereNotNull('expiry_date')->where('expiry_date', '<', now()->toDateString()))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        $rates = $this->rates($reseller);

        return view('reseller.clients', compact('reseller', 'clients', 'q', 'status', 'rates'));
    }

    private function rules(?Customer $client = null): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'expiry_date' => ['nullable', 'date'],
            'pppoe_username' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('customers', 'pppoe_username')->ignore($client?->id)],
            'pppoe_password' => ['required', 'string', 'max:64'],
            'package_id' => ['required', 'exists:packages,id'],
        ];
    }

    public function createClient(Request $request)
    {
        $reseller = $this->me($request);
        return view('reseller.client_form', [
            'reseller' => $reseller,
            'client' => new Customer(),
            'packages' => $this->tariffPackages($reseller),
            'rates' => $this->rates($reseller),
        ]);
    }

    public function storeClient(Request $request)
    {
        $reseller = $this->me($request);
        $data = $request->validate($this->rules());
        if (! empty($data['expiry_date']) && \Illuminate\Support\Carbon::parse($data['expiry_date'])->lt(today())) {
            return back()->withErrors(['expiry_date' => 'Expiry date ajker age hote pare na.'])->withInput();
        }

        $rate = ResellerBilling::rate($reseller->id, (int) $data['package_id']);
        if ($rate === null) {
            return back()->withErrors(['package_id' => 'Ei package tomar tariff e nai. Admin er sathe jogajog koro.'])->withInput();
        }
        $first = ResellerBilling::daily($rate, now());
        if ($reseller->balance < $first) {
            return back()->withErrors(['package_id' => 'Balance kom. Notun user dite kom-pokkhe ৳ ' . number_format($first, 2) . ' balance lagbe. Age fund add koro.'])->withInput();
        }

        $data['reseller_id'] = $reseller->id;
        $data['status'] = 'active';
        $data['connection_date'] = now()->toDateString();
        $data['customer_code'] = 'C' . str_pad((string) ((Customer::max('id') ?? 0) + 1), 5, '0', STR_PAD_LEFT);
        Customer::create($data);

        return redirect()->route('reseller.clients')->with('success', 'Client add hoyeche. Aj theke daily charge shuru.');
    }

    public function editClient(Request $request, Customer $customer)
    {
        $reseller = $this->me($request);
        $client = $this->own($request, $customer);

        return view('reseller.client_form', [
            'reseller' => $reseller,
            'client' => $client,
            'packages' => $this->tariffPackages($reseller),
            'rates' => $this->rates($reseller),
        ]);
    }

    public function updateClient(Request $request, Customer $customer)
    {
        $reseller = $this->me($request);
        $client = $this->own($request, $customer);

        if ($client->status === 'disconnected') {
            return redirect()->route('reseller.clients')->with('error', 'Left user edit kora jay na. Admin er sathe jogajog koro.');
        }

        $data = $request->validate($this->rules($client));
        if ($client->status === 'active' && ! empty($data['expiry_date'])
            && \Illuminate\Support\Carbon::parse($data['expiry_date'])->lt(today())) {
            return back()->withErrors(['expiry_date' => 'Expiry date ager hole client suspend hoye jabe. Notun date dao.'])->withInput();
        }
        if (ResellerBilling::rate($reseller->id, (int) $data['package_id']) === null) {
            return back()->withErrors(['package_id' => 'Ei package tomar tariff e nai.'])->withInput();
        }

        $client->update($data);
        return redirect()->route('reseller.clients')->with('success', 'Client update hoyeche.');
    }

    public function toggleClient(Request $request, Customer $customer)
    {
        $reseller = $this->me($request);
        $client = $this->own($request, $customer);

        if ($client->status === 'disconnected') {
            return back()->with('error', 'Left user ke shudhu admin chalu korte pare.');
        }

        if ($client->status === 'active') {
            $client->update(['status' => 'suspended', 'reseller_blocked' => false]);
            return back()->with('success', $client->name . ' suspend hoyeche. (Suspend thakleo daily charge katbe.)');
        }

        if ($client->expiry_date && $client->expiry_date->lt(today()) && ! ($client->extended_until && $client->extended_until->gte(today()))) {
            return back()->with('error', 'Bill date expire hoyeche. Age Edit e giye notun expiry date dao.');
        }

        $rate = ResellerBilling::rate($reseller->id, (int) $client->package_id);
        if ($rate === null) {
            return back()->with('error', 'Ei user er package tomar tariff e nai. Admin er sathe jogajog koro.');
        }
        if ($reseller->balance < ResellerBilling::daily($rate, now())) {
            return back()->with('error', 'Balance kom. Age fund add koro.');
        }

        $client->update(['status' => 'active', 'reseller_blocked' => false]);
        ResellerBilling::chargeCustomerToday($client);

        return back()->with('success', $client->name . ' ekhon active.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
        ]);

        $r = $this->me($request);

        if (! Hash::check($request->input('current_password'), (string) $r->password)) {
            return back()->withErrors(['current_password' => 'Ager password thik nai.']);
        }

        $r->forceFill(['password' => Hash::make($request->input('password'))])->save();
        return back()->with('success', 'Password bodle geche.');
    }
}
