<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Lookup;
use App\Models\Package;
use App\Services\Sms;
use App\Support\ClientFilter;
use App\Support\InvoiceFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BulkController extends Controller
{
    private const MAX = 2000;

    private const SIMPLE_LOOKUPS = [
        'client_type' => 'client_type_id', 'connection_type' => 'connection_type_id',
        'protocol_type' => 'protocol_type_id', 'billing_status' => 'billing_status_id',
        'profile' => 'profile_id',
    ];

    public function apply(Request $request)
    {
        @set_time_limit(180);

        $data = $request->validate([
            'source' => ['required', Rule::in(['clients', 'billing'])],
            'action' => ['required', 'string', 'max:40'],
            'scope' => ['required', Rule::in(['selected', 'filtered'])],
            'ids' => ['array'],
            'ids.*' => ['integer'],
            'filters' => ['nullable', 'string', 'max:3000'],
            'value' => ['nullable'],
        ]);

        parse_str((string) ($data['filters'] ?? ''), $params);
        $fr = Request::create('/', 'GET', is_array($params) ? $params : []);
        $ids = array_map('intval', $data['ids'] ?? []);

        if ($data['scope'] === 'selected' && ! $ids) {
            return back()->with('error', 'Kono row select kora nai.');
        }

        if ($data['source'] === 'clients') {
            $q = $data['scope'] === 'selected'
                ? Customer::whereNull('reseller_id')->whereIn('id', $ids)
                : ClientFilter::apply(Customer::query()->whereNull('reseller_id'), $fr);
        } else {
            $q = $data['scope'] === 'selected'
                ? Customer::whereIn('id', Invoice::whereIn('id', $ids)->select('customer_id'))
                : Customer::whereIn('id', InvoiceFilter::query($fr)->select('customer_id'));
        }

        $total = (clone $q)->count();
        if ($total === 0) {
            return back()->with('error', 'Kono client paoa jayni.');
        }
        if ($total > self::MAX) {
            return back()->with('error', "Ekbare max " . self::MAX . " ta e kora jay. Tomar filter e {$total} ta, filter chhoto koro.");
        }

        $action = $data['action'];
        $value = $request->input('value');
        $customers = $q->orderBy('id')->get();

        $ok = 0;
        $skipped = 0;
        $msg = null;

        $need = fn (array $rules) => Validator::make(['value' => $value], ['value' => $rules])->validate();

        switch ($action) {
            case 'package':
                $need(['required', Rule::exists('packages', 'id')]);
                foreach ($customers as $c) {
                    $c->update(['package_id' => (int) $value]);
                    $ok++;
                }
                $msg = 'Package: ' . Package::find($value)?->name;
                break;

            case 'status':
            case 'enable':
            case 'disable':
                $to = $action === 'enable' ? 'active' : ($action === 'disable' ? 'suspended' : $value);
                if (! in_array($to, ['active', 'suspended', 'disconnected'], true)) {
                    return back()->with('error', 'Status thik nai.');
                }
                foreach ($customers as $c) {
                    if ($to === 'active' && $c->expiry_date && $c->expiry_date->lt(today()) && ! ($c->extended_until && $c->extended_until->gte(today()))) {
                        $skipped++;
                        continue;
                    }
                    $c->update(['status' => $to, 'reseller_blocked' => false]);
                    $ok++;
                }
                $msg = 'Status: ' . ($to === 'disconnected' ? 'Left' : ucfirst($to));
                break;

            case 'zone':
                $need(['required', Rule::exists('lookups', 'id')->where('type', 'zone')]);
                foreach ($customers as $c) {
                    $c->update(['zone_id' => (int) $value, 'sub_zone_id' => null, 'box_id' => null]);
                    $ok++;
                }
                $msg = 'Zone change (sub zone ar box khali hoyeche)';
                break;

            case 'district':
                $need(['required', Rule::exists('lookups', 'id')->where('type', 'district')]);
                foreach ($customers as $c) {
                    $c->update(['district_id' => (int) $value, 'upazila_id' => null]);
                    $ok++;
                }
                $msg = 'District change (upazila khali hoyeche)';
                break;

            case 'upazila':
                $need(['required', Rule::exists('lookups', 'id')->where('type', 'upazila')]);
                $district = Lookup::where('id', $value)->value('parent_id');
                foreach ($customers as $c) {
                    $c->update(['upazila_id' => (int) $value, 'district_id' => $district]);
                    $ok++;
                }
                $msg = 'Upazila (Thana) change';
                break;

            case 'extend_days':
                $need(['required', 'integer', 'min:1', 'max:365']);
                foreach ($customers as $c) {
                    $base = ($c->expiry_date && $c->expiry_date->gte(today())) ? $c->expiry_date->copy() : today();
                    $c->update(['expiry_date' => $base->addDays((int) $value)->toDateString()]);
                    $ok++;
                }
                $msg = "Expiry date {$value} din barano hoyeche";
                break;

            case 'extend_to':
                $need(['required', 'date', 'after_or_equal:today']);
                foreach ($customers as $c) {
                    $c->update(['expiry_date' => \Illuminate\Support\Carbon::parse($value)->toDateString()]);
                    $ok++;
                }
                $msg = 'Expiry date set: ' . $value;
                break;

            case 'vip_on':
            case 'vip_off':
                foreach ($customers as $c) {
                    $c->update(['is_vip' => $action === 'vip_on']);
                    $ok++;
                }
                $msg = $action === 'vip_on' ? 'VIP kora hoyeche' : 'VIP soranu hoyeche';
                break;

            case 'waiver_on':
            case 'waiver_off':
                foreach ($customers as $c) {
                    $c->update(['is_waiver' => $action === 'waiver_on']);
                    $ok++;
                }
                $msg = $action === 'waiver_on' ? 'Waiver kora hoyeche' : 'Waiver soranu hoyeche';
                break;

            case 'sms':
                $need(['required', 'string', 'max:300']);
                foreach ($customers as $c) {
                    $log = Sms::send($c->phone, (string) $value, 'bulk', $c->id);
                    $log->status === 'failed' ? $skipped++ : $ok++;
                }
                $msg = 'SMS (' . (config('sms.driver') === 'http' ? 'pathano hoyeche' : 'log mode: asol SMS jay ni') . ')';
                break;

            case 'router':
                $need(['required', 'string', 'max:50']);
                foreach ($customers as $c) {
                    $c->update(['router' => $value]);
                    $ok++;
                }
                $msg = "Server {$value} e move kora hoyeche";
                break;

            case 'delete':
            case 'delete_force':
                $need(['required', 'in:DELETE']);
                foreach ($customers as $c) {
                    \App\Services\ClientDeleter::run($c, $action === 'delete_force') === null ? $ok++ : $skipped++;
                }
                $msg = $action === 'delete_force' ? 'Delete (payment/bill soho)' : 'Delete (payment thaka gulo skip)';
                break;

            case 'left':
                $need(['nullable', 'string', 'max:200']);
                foreach ($customers as $c) {
                    $c->update([
                        'status' => 'disconnected', 'reseller_blocked' => false,
                        'left_reason' => ($value !== null && $value !== '') ? $value : null,
                    ]);
                    $ok++;
                }
                $msg = 'Left client kora hoyeche (daily charge bondho)';
                break;

            case 'grace':
                $need(['required', 'integer', 'min:1', 'max:60']);
                foreach ($customers as $c) {
                    if ($c->status === 'disconnected') {
                        $skipped++;
                        continue;
                    }
                    $c->grantExtension((int) $value);
                    $ok++;
                }
                $msg = "Extension (grace) {$value} din dewa hoyeche";
                break;

            case 'grace_clear':
                foreach ($customers as $c) {
                    $c->update(['extended_until' => null]);
                    $ok++;
                }
                $msg = 'Extension shoriye newa hoyeche';
                break;

            case 'mac_bind':
                foreach ($customers as $c) {
                    $mac = $c->mac_address;
                    if (! $mac) {
                        $mac = DB::table('radacct')->where('username', $c->pppoe_username)
                            ->whereNotNull('callingstationid')->where('callingstationid', '!=', '')
                            ->orderByDesc('acctstarttime')->value('callingstationid');
                    }
                    if (! $mac) {
                        $skipped++;
                        continue;
                    }
                    $c->update(['mac_address' => $mac, 'mac_bound' => true]);
                    $ok++;
                }
                $msg = 'MAC bind (shesh session er MAC lock kora hoyeche)';
                break;

            case 'mac_unbind':
                foreach ($customers as $c) {
                    $c->update(['mac_bound' => false]);
                    $ok++;
                }
                $msg = 'MAC unbind';
                break;

            default:
                if (isset(self::SIMPLE_LOOKUPS[$action])) {
                    $need(['required', Rule::exists('lookups', 'id')->where('type', $action)]);
                    foreach ($customers as $c) {
                        $c->update([self::SIMPLE_LOOKUPS[$action] => (int) $value]);
                        $ok++;
                    }
                    $msg = config("lookups.$action.label") . ' change';
                    break;
                }
                return back()->with('error', 'Ei action chena jay na.');
        }

        $text = "{$msg}: {$ok} ta client e hoyeche." . ($skipped ? " {$skipped} ta skip (expired / failed / MAC paoa jayni)." : '');
        return back()->with('success', $text);
    }
}
