<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Lookup;
use App\Models\Package;
use App\Models\Reseller;
use App\Services\ResellerBilling;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    private function lookupRule(string $type): array
    {
        return ['nullable', Rule::exists('lookups', 'id')->where('type', $type)];
    }

    private function rules(?Customer $customer = null): array
    {
        $r = [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'pppoe_username' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._@ -]+$/',
                Rule::unique('customers', 'pppoe_username')->ignore($customer?->id)],
            'pppoe_password' => ['required', 'string', 'max:64'],
            'package_id' => ['required', 'exists:packages,id'],
            'reseller_id' => ['nullable', 'exists:resellers,id'],
            'router' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(['active', 'suspended', 'disconnected'])],
            'connection_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'monthly_bill' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'billing_day' => ['nullable', 'integer', 'between:1,31'],
            'road_no' => ['nullable', 'string', 'max:30'],
            'house_no' => ['nullable', 'string', 'max:30'],
            'r_address' => ['nullable', 'string', 'max:500'],
            'nid' => ['nullable', 'string', 'max:30'],
            'remarks' => ['nullable', 'string', 'max:500'],
            'device' => ['nullable', 'string', 'max:100'],
            'purchase_date' => ['nullable', 'date'],
            'assigned_employee' => ['nullable', 'string', 'max:100'],
            'mac_address' => ['nullable', 'string', 'max:40', 'regex:/^([0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$/'],
        ];
        foreach (config('lookups') as $type => $cfg) {
            $r[$cfg['column']] = $this->lookupRule($type);
        }
        return $r;
    }

    private function dataErrors(array $data): ?array
    {
        if (! empty($data['reseller_id'])
            && ResellerBilling::rate((int) $data['reseller_id'], (int) $data['package_id']) === null) {
            return ['reseller_id' => 'Ei reseller er jonno ei package e tariff set kora nai. Age Resellers → Tariff config e rate dao.'];
        }

        if (($data['status'] ?? '') === 'active' && ! empty($data['expiry_date'])
            && Carbon::parse($data['expiry_date'])->lt(today())) {
            return ['expiry_date' => 'Expiry date ager, tai Active kora jabe na. Age notun expiry date dao.'];
        }

        foreach (config('lookups') as $type => $cfg) {
            if (! $cfg['parent'] || empty($data[$cfg['column']])) {
                continue;
            }
            $parentCol = config("lookups.{$cfg['parent']}.column");
            if (empty($data[$parentCol])) {
                continue;
            }
            $parentId = Lookup::where('id', $data[$cfg['column']])->value('parent_id');
            if ((int) $parentId !== (int) $data[$parentCol]) {
                return [$cfg['column'] => $cfg['label'] . ' ta nirbachito ' . strtolower(config("lookups.{$cfg['parent']}.label")) . ' er under na.'];
            }
        }

        return null;
    }

    private function normalizeMac(?string $mac): ?string
    {
        $mac = trim((string) $mac);
        return $mac === '' ? null : strtoupper(str_replace('-', ':', $mac));
    }

    private function lookups()
    {
        return Lookup::where('is_active', true)->orderBy('name')->get()->groupBy('type');
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $zone = $request->query('zone');
        $connType = $request->query('connection_type');
        $clientType = $request->query('client_type');

        $customers = Customer::with('package', 'zone', 'clientType')->whereNull('reseller_id')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                      ->orWhere('phone', 'like', "%{$q}%")
                      ->orWhere('pppoe_username', 'like', "%{$q}%")
                      ->orWhere('customer_code', 'like', "%{$q}%");
                });
            })
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when(ctype_digit((string) $zone), fn ($query) => $query->where('zone_id', (int) $zone))
            ->when(ctype_digit((string) $connType), fn ($query) => $query->where('connection_type_id', (int) $connType))
            ->when(ctype_digit((string) $clientType), fn ($query) => $query->where('client_type_id', (int) $clientType))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $lookups = $this->lookups();

        return view('customers.index', compact('customers', 'q', 'status', 'zone', 'connType', 'clientType', 'lookups'));
    }

    public function create()
    {
        $customer = new Customer([
            'status' => 'active',
            'connection_date' => now()->toDateString(),
        ]);
        $packages = Package::where('is_active', true)->orderBy('price')->get();
        $resellers = Reseller::orderBy('name')->get(['id', 'name']);
        $lookups = $this->lookups();
        $req = request()->filled('request') ? \App\Models\ClientRequest::find((int) request('request')) : null;
        if ($req && $req->status === 'pending') {
            $customer->fill(['name' => $req->name, 'phone' => $req->phone, 'address' => $req->address, 'package_id' => $req->package_id]);
        } else {
            $req = null;
        }
        return view('customers.form', compact('customer', 'packages', 'resellers', 'lookups', 'req'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['reseller_id'] = $data['reseller_id'] ?: null;
        $data['is_vip'] = $request->boolean('is_vip');
        $data['is_waiver'] = $request->boolean('is_waiver');
        $data['mac_bound'] = $request->boolean('mac_bound');
        $data['mac_address'] = $this->normalizeMac($data['mac_address'] ?? null);
        if ($data['mac_bound'] && ! $data['mac_address']) {
            return back()->withErrors(['mac_address' => 'MAC lock korte hole MAC address dite hobe.'])->withInput();
        }

        if ($err = $this->dataErrors($data)) {
            return back()->withErrors($err)->withInput();
        }

        $data['customer_code'] = 'C' . str_pad((string) ((Customer::max('id') ?? 0) + 1), 5, '0', STR_PAD_LEFT);
        $new = Customer::create($data);
        $billMsg = '';
        if ($request->boolean('generate_bill') && ! $new->reseller_id && $new->status === 'active') {
            $inv = \App\Services\InvoiceMaker::forNewClient($new);
            if ($inv) {
                $billMsg = ' Bill toiri hoyeche: ' . $inv->invoice_no . ' (৳ ' . number_format($inv->amount) . '), Billing list e dekhabe.';
            }
        }
        if ($rid = (int) $request->input('request_id')) {
            \App\Models\ClientRequest::where('id', $rid)->where('status', 'pending')
                ->update(['status' => 'done', 'customer_id' => $new->id, 'reviewed_by' => auth()->user()->name]);
        }
        return redirect()->route(! empty($data['reseller_id']) ? 'reseller-clients.index' : 'customers.index')->with('success', 'Customer add hoyeche.' . $billMsg);
    }

    public function edit(Customer $customer)
    {
        $packages = Package::orderBy('price')->get();
        $resellers = Reseller::orderBy('name')->get(['id', 'name']);
        $lookups = $this->lookups();
        return view('customers.form', compact('customer', 'packages', 'resellers', 'lookups'));
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate($this->rules($customer));
        $data['reseller_id'] = $data['reseller_id'] ?: null;
        $data['is_vip'] = $request->boolean('is_vip');
        $data['is_waiver'] = $request->boolean('is_waiver');
        $data['mac_bound'] = $request->boolean('mac_bound');
        $data['mac_address'] = $this->normalizeMac($data['mac_address'] ?? null);
        if ($data['mac_bound'] && ! $data['mac_address']) {
            return back()->withErrors(['mac_address' => 'MAC lock korte hole MAC address dite hobe.'])->withInput();
        }

        if ($err = $this->dataErrors($data)) {
            return back()->withErrors($err)->withInput();
        }

        if ($data['status'] !== 'suspended' || ! $data['reseller_id']) {
            $data['reseller_blocked'] = false;
        }

        $customer->update($data);
        return redirect()->route(! empty($data['reseller_id']) ? 'reseller-clients.index' : 'customers.index')->with('success', 'Customer update hoyeche.');
    }

    public function portalPassword(Customer $customer)
    {
        $pw = (string) random_int(100000, 999999);
        $customer->forceFill(['portal_password' => Hash::make($pw), 'must_change_password' => true])->save();
        $customer->tokens()->delete();
        \Illuminate\Support\Facades\DB::table('app_devices')->where('customer_id', $customer->id)->delete();

        return back()->with('success', "App/portal login: Code {$customer->customer_code} · Password {$pw} ({$customer->name}). Eta ekhon-i customer ke dao, abar dekhano jabe na.");
    }

    public function toggle(Customer $customer)
    {
        if ($customer->status !== 'active' && $customer->expiry_date && $customer->expiry_date->lt(today()) && ! ($customer->extended_until && $customer->extended_until->gte(today()))) {
            return back()->with('error', 'Expiry date pare geche. Age Edit e giye notun expiry date dao.');
        }

        $customer->update([
            'status' => $customer->status === 'active' ? 'suspended' : 'active',
            'reseller_blocked' => false,
        ]);
        return back()->with('success', $customer->name . ' ekhon ' . $customer->status . '.');
    }
}
