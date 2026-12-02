<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Reseller;
use App\Models\ResellerNotice;
use App\Services\ResellerBilling;
use App\Services\Usage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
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

    private function resolveResellerRouter(Reseller $reseller): ?string
    {
        if (! $reseller->router_id || ! Schema::hasTable('mikrotik_servers')) {
            return null;
        }
        $row = DB::table('mikrotik_servers')->where('id', $reseller->router_id)->first();
        if (! $row) {
            return null;
        }
        return (string) ($row->name ?? $row->ip ?? '');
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
        $request->session()->forget(['reseller_id', 'impersonating_reseller']);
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

        $monthStart = now()->startOfMonth()->toDateString();
        $monthlyCharged = (float) DB::table('reseller_charges')
            ->where('reseller_id', $reseller->id)
            ->where('charge_date', '>=', $monthStart)
            ->sum('amount');

        $ratesMap = $this->rates($reseller);
        $activePkgs = DB::table('customers')
            ->where('reseller_id', $reseller->id)
            ->where('status', 'active')
            ->pluck('package_id');

        $monthlyTariffTotal = 0.0;
        foreach ($activePkgs as $pkgId) {
            $monthlyTariffTotal += (float) ($ratesMap[$pkgId] ?? 0);
        }

        $newThisMonth = (int) DB::table('customers')
            ->where('reseller_id', $reseller->id)
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        $rawMonthly = DB::table('customers')
            ->where('reseller_id', $reseller->id)
            ->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as cnt")
            ->groupBy('ym')
            ->pluck('cnt', 'ym');

        $monthlyNewSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $key = $m->format('Y-m');
            $monthlyNewSeries[] = [
                'label' => $m->format('M'),
                'value' => (int) ($rawMonthly[$key] ?? 0),
            ];
        }

        $topDueClients = Customer::with('package')
            ->where('reseller_id', $reseller->id)
            ->where('status', '!=', 'disconnected')
            ->where(function ($w) {
                $w->where('status', 'suspended')
                  ->orWhere(function ($q) {
                      $q->whereNotNull('expiry_date')
                        ->where('expiry_date', '<', now()->toDateString());
                  });
            })
            ->orderBy('expiry_date')
            ->limit(20)
            ->get();

        return view('reseller.dashboard', compact(
            'reseller', 'dailyTotal', 'daysLeft', 'counts', 'online',
            'series', 'notices', 'txns', 'monthlyCharged',
            'monthlyTariffTotal', 'newThisMonth', 'monthlyNewSeries', 'topDueClients', 'ratesMap'
        ));
    }

    public function ledger(Request $request)
    {
        $reseller = $this->me($request);
        $txns = $reseller->transactions()->orderByDesc('id')->paginate(25);
        return view('reseller.ledger', compact('reseller', 'txns'));
    }

    public function exportLedger(Request $request)
    {
        $reseller = $this->me($request);
        $txns = $reseller->transactions()->orderByDesc('id')->get();
        $filename = 'reseller-billing-history-' . $reseller->id . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($txns) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Type', 'Method', 'Reference', 'Note', 'Amount', 'Balance After']);
            foreach ($txns as $t) {
                fputcsv($out, [
                    optional($t->created_at)->format('Y-m-d H:i:s'),
                    $t->type,
                    $t->method === 'daily' ? 'Daily charge' : $t->method,
                    $t->reference ?: '',
                    $t->note ?: '',
                    number_format((float) $t->amount, 2, '.', ''),
                    number_format((float) $t->balance_after, 2, '.', ''),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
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

    public function exportClients(Request $request)
    {
        $reseller = $this->me($request);
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $clients = Customer::with('package')->where('reseller_id', $reseller->id)
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('pppoe_username', 'like', "%{$q}%")))
            ->when($status, fn ($x) => $x->where('status', $status))
            ->when($request->query('expired'), fn ($x) => $x->where('status', 'active')->whereNotNull('expiry_date')->where('expiry_date', '<', now()->toDateString()))
            ->orderBy('id')->get();

        $rates = $this->rates($reseller);
        $daysInMonth = max(1, now()->daysInMonth);
        $filename = 'reseller-clients-' . $reseller->id . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($clients, $rates, $daysInMonth) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Code', 'Name', 'Phone', 'PPPoE Username', 'Package', 'Router', 'Daily Rate', 'Expiry Date', 'Status', 'Address']);
            foreach ($clients as $c) {
                $rate = $rates[$c->package_id] ?? null;
                fputcsv($out, [
                    $c->customer_code,
                    $c->name,
                    $c->phone,
                    $c->pppoe_username,
                    $c->package->name ?? '',
                    $c->router ?: '',
                    $rate !== null ? number_format(((float) $rate) / $daysInMonth, 2, '.', '') : '',
                    optional($c->expiry_date)->format('Y-m-d') ?: '',
                    $c->status === 'disconnected' ? 'left' : $c->status,
                    $c->address ?: '',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importSample()
    {
        $filename = 'reseller-client-import-sample.csv';
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['name', 'phone', 'pppoe_username', 'pppoe_password', 'package_id', 'expiry_date', 'address']);
            fputcsv($out, ['Rahim Uddin', '01700000000', 'rahim.pppoe', '123456', '1', now()->addDays(30)->format('Y-m-d'), 'Jamalpur Sadar']);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importClients(Request $request)
    {
        $reseller = $this->me($request);
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $path = $request->file('csv_file')->getRealPath();
        $handle = fopen($path, 'r');
        if (! $handle) {
            return back()->with('error', 'CSV file open kora jayni.');
        }

        $rates = $this->rates($reseller);
        $routerName = $this->resolveResellerRouter($reseller);
        $nextCodeNum = (int) (Customer::max('id') ?? 0);
        $imported = 0;
        $skipped = [];
        $rowNum = 0;
        $headerMap = null;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            if (empty(array_filter($row, fn ($v) => trim((string) $v) !== ''))) {
                continue;
            }

            if ($rowNum === 1) {
                $normalized = array_map(fn ($h) => strtolower(trim((string) $h)), $row);
                if (in_array('pppoe_username', $normalized, true) || in_array('name', $normalized, true)) {
                    $headerMap = array_flip($normalized);
                    continue;
                }
            }

            $getCol = function (string $key, int $fallbackIndex) use ($row, $headerMap): string {
                if ($headerMap !== null && array_key_exists($key, $headerMap)) {
                    return trim((string) ($row[$headerMap[$key]] ?? ''));
                }
                return trim((string) ($row[$fallbackIndex] ?? ''));
            };

            $name = $getCol('name', 0);
            $phone = $getCol('phone', 1);
            $pppoeUser = $getCol('pppoe_username', 2);
            $pppoePass = $getCol('pppoe_password', 3);
            $pkgRaw = $getCol('package_id', 4);
            $expiryRaw = $getCol('expiry_date', 5);
            $address = $getCol('address', 6);

            if ($name === '' || $phone === '' || $pppoeUser === '' || $pppoePass === '' || $pkgRaw === '') {
                $skipped[] = "Row {$rowNum}: Required field missing.";
                continue;
            }
            if (! preg_match('/^[A-Za-z0-9._-]+$/', $pppoeUser)) {
                $skipped[] = "Row {$rowNum} ({$pppoeUser}): Invalid PPPoE username.";
                continue;
            }
            if (Customer::where('pppoe_username', $pppoeUser)->exists()) {
                $skipped[] = "Row {$rowNum} ({$pppoeUser}): PPPoE username already exists.";
                continue;
            }

            $packageId = is_numeric($pkgRaw)
                ? (int) $pkgRaw
                : (int) (Package::whereRaw('LOWER(name) = ?', [strtolower($pkgRaw)])->value('id') ?? 0);

            if (! $packageId || ! isset($rates[$packageId])) {
                $skipped[] = "Row {$rowNum} ({$pppoeUser}): Package not in reseller tariff.";
                continue;
            }

            $firstCharge = ResellerBilling::daily((float) $rates[$packageId], now());
            $currentBalance = (float) Reseller::where('id', $reseller->id)->value('balance');
            if ($currentBalance < $firstCharge) {
                $skipped[] = "Row {$rowNum} ({$pppoeUser}): Insufficient reseller balance.";
                continue;
            }

            $expiryDate = null;
            if ($expiryRaw !== '') {
                try {
                    $parsedExpiry = Carbon::parse($expiryRaw);
                    if ($parsedExpiry->lt(today())) {
                        $skipped[] = "Row {$rowNum} ({$pppoeUser}): Expiry date in the past.";
                        continue;
                    }
                    $expiryDate = $parsedExpiry->toDateString();
                } catch (\Throwable $e) {
                    $skipped[] = "Row {$rowNum} ({$pppoeUser}): Invalid expiry date.";
                    continue;
                }
            }

            $nextCodeNum++;
            $payload = [
                'customer_code' => 'C' . str_pad((string) $nextCodeNum, 5, '0', STR_PAD_LEFT),
                'name' => $name,
                'phone' => $phone,
                'address' => $address !== '' ? $address : null,
                'expiry_date' => $expiryDate,
                'pppoe_username' => $pppoeUser,
                'pppoe_password' => $pppoePass,
                'package_id' => $packageId,
                'reseller_id' => $reseller->id,
                'status' => 'active',
                'connection_date' => now()->toDateString(),
            ];
            if ($routerName !== null && $routerName !== '') {
                $payload['router'] = $routerName;
            }

            Customer::create($payload);
            $imported++;
        }
        fclose($handle);

        $msg = "{$imported} ta client import hoyeche.";
        if (! empty($skipped)) {
            $msg .= ' Skipped (' . count($skipped) . '): ' . implode(' | ', array_slice($skipped, 0, 5));
        }

        return back()->with($imported > 0 ? 'success' : 'error', $msg);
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
        if (! empty($data['expiry_date']) && Carbon::parse($data['expiry_date'])->lt(today())) {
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

        $routerName = $this->resolveResellerRouter($reseller);
        if ($routerName !== null && $routerName !== '') {
            $data['router'] = $routerName;
        }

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
            && Carbon::parse($data['expiry_date'])->lt(today())) {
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

    public function billing(Request $request)
    {
        $reseller = $this->me($request);
        $ratesMap = $this->rates($reseller);
        $today = now()->toDateString();

        $allClients = Customer::with('package')
            ->where('reseller_id', $reseller->id)
            ->where('status', '!=', 'disconnected')
            ->get();

        $onlineUsernames = Usage::openSessions()
            ->whereIn('username', $allClients->pluck('pppoe_username')->filter())
            ->pluck('username')
            ->flip();

        $paidClientCount = 0;
        $dueClientCount = 0;
        $paidAmount = 0.0;
        $dueAmount = 0.0;

        foreach ($allClients as $c) {
            $bill = (float) ($ratesMap[$c->package_id] ?? ($c->monthly_bill ?? 0));
            $isDue = ($c->status === 'suspended') || ($c->expiry_date && $c->expiry_date->toDateString() < $today);
            if ($isDue) {
                $dueClientCount++;
                $dueAmount += $bill;
            } else {
                $paidClientCount++;
                $paidAmount += $bill;
            }
        }

        $filter = $request->get('filter', 'all');
        $q = trim((string) $request->get('q', ''));

        $filtered = $allClients->filter(function ($c) use ($filter, $q, $today) {
            $isDue = ($c->status === 'suspended') || ($c->expiry_date && $c->expiry_date->toDateString() < $today);
            $isExpired = $c->expiry_date && $c->expiry_date->toDateString() < $today;

            if ($filter === 'due' && !$isDue) {
                return false;
            }
            if ($filter === 'paid' && $isDue) {
                return false;
            }
            if ($filter === 'expired' && !$isExpired) {
                return false;
            }

            if ($q !== '') {
                $hay = strtolower(implode(' ', [
                    (string) $c->customer_code,
                    (string) $c->pppoe_username,
                    (string) $c->name,
                    (string) $c->phone,
                    (string) optional($c->package)->name,
                ]));
                if (str_contains($hay, strtolower($q)) === false) {
                    return false;
                }
            }
            return true;
        })->values();

        $perPage = (int) $request->get('per_page', 25);
        if (!in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 25;
        }
        $page = max(1, (int) $request->get('page', 1));
        $clients = new \Illuminate\Pagination\LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('reseller.billing', compact(
            'reseller', 'clients', 'ratesMap', 'onlineUsernames', 'today',
            'paidClientCount', 'dueClientCount', 'paidAmount', 'dueAmount', 'filter', 'q', 'perPage'
        ));
    }

    public function exportBilling(Request $request)
    {
        $reseller = $this->me($request);
        $ratesMap = $this->rates($reseller);
        $today = now()->toDateString();

        $rows = Customer::with('package')
            ->where('reseller_id', $reseller->id)
            ->where('status', '!=', 'disconnected')
            ->orderBy('id')
            ->get();

        $filename = 'reseller-billing-' . now()->format('Y-m-d') . '.csv';
        return response()->streamDownload(function () use ($rows, $ratesMap, $today) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Code', 'PPPoE ID', 'Client Name', 'Mobile', 'Package', 'Expiry Date', 'Monthly Bill', 'Due', 'Status']);
            foreach ($rows as $c) {
                $bill = (float) ($ratesMap[$c->package_id] ?? ($c->monthly_bill ?? 0));
                $isDue = ($c->status === 'suspended') || ($c->expiry_date && $c->expiry_date->toDateString() < $today);
                fputcsv($out, [
                    $c->customer_code ?: ('C-' . $c->id),
                    $c->pppoe_username,
                    $c->name,
                    $c->phone,
                    optional($c->package)->name ?? '-',
                    $c->expiry_date ? $c->expiry_date->toDateString() : '-',
                    number_format($bill, 2, '.', ''),
                    number_format($isDue ? $bill : 0, 2, '.', ''),
                    $c->status,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function refreshBillingClient(Request $request, Customer $customer)
    {
        $reseller = $this->me($request);
        abort_unless((int) $customer->reseller_id === (int) $reseller->id, 403);

        $customer->touch();
        return back()->with('success', ($customer->pppoe_username ?: $customer->name) . ' er status refresh hoyeche.');
    }

    public function payBillingClient(Request $request, Customer $customer)
    {
        $reseller = $this->me($request);
        abort_unless((int) $customer->reseller_id === (int) $reseller->id, 403);

        $baseExpiry = ($customer->expiry_date && $customer->expiry_date->isFuture())
            ? $customer->expiry_date->copy()
            : now();
        $customer->expiry_date = $baseExpiry->addDays(30)->toDateString();
        $customer->status = 'active';
        $customer->suspend_reason = null;
        $customer->save();

        return back()->with('success', ($customer->pppoe_username ?: $customer->name) . ' er bill collect / expiry 30 din barano hoyeche.');
    }
}
