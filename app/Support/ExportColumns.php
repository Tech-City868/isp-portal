<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Http\Request;

class ExportColumns
{
    /** key => [label, default checked] */
    public static function clients(): array
    {
        return [
            'sr' => ['Sr.No.', true], 'code' => ['C.Code', true], 'userid' => ['UserID/IP', true], 'password' => ['Password', false],
            'name' => ['Name', true], 'email' => ['Email', true], 'mobile' => ['Mobile', true], 'road_no' => ['Road No.', true],
            'house_no' => ['House No.', true], 'address' => ['Address', true], 'zone' => ['Zone', true], 'sub_zone' => ['SubZone', true],
            'box' => ['Box', true], 'package' => ['Package', true], 'server' => ['Server', true], 'protocol' => ['Protocol', true],
            'speed' => ['Speed', true], 'mac' => ['MACAdrs.', true], 'mbill' => ['M.Bill', true], 'ex_date' => ['Ex.Date', true],
            'con_type' => ['Con.Type', true], 'cus_type' => ['Cus.Type', true], 'b_status' => ['B.Status', true], 'r_address' => ['R.Address', true],
            'joining' => ['Joining Date', true], 'nid' => ['NID', true], 'remarks' => ['Remarks', true], 'thana' => ['Thana', true],
            'district' => ['District', true], 'device' => ['Device', true], 'purchase' => ['Purchase Date', true],
            'employee' => ['Assigned Employee', true], 'profile' => ['Profile', true], 'status' => ['Status', true],
        ];
    }

    public static function invoices(): array
    {
        return [
            'sr' => ['Sr.No.', true], 'invoice' => ['Invoice No.', true], 'month' => ['Month', true], 'client' => ['Client', true],
            'mobile' => ['Mobile', true], 'userid' => ['UserID/IP', true], 'package' => ['Package', true], 'zone' => ['Zone', true],
            'sub_zone' => ['SubZone', true], 'box' => ['Box', true], 'amount' => ['Amount', true], 'paid' => ['Paid', true],
            'due' => ['Due', true], 'status' => ['Payment status', true], 'due_date' => ['Due date', true], 'client_status' => ['Client status', true],
        ];
    }

    /** ?cols=a,b,c theke valid key gulo (order thik rekhe). Faka hole default gulo. */
    public static function pick(Request $r, array $all): array
    {
        $want = array_filter(explode(',', (string) $r->query('cols', '')));
        $keys = array_values(array_filter(array_keys($all), fn ($k) => in_array($k, $want, true)));
        return $keys ?: array_values(array_keys(array_filter($all, fn ($c) => $c[1])));
    }

    public static function labels(array $all, array $keys): array
    {
        return array_map(fn ($k) => $all[$k][0], $keys);
    }

    private static function d($v): string
    {
        return $v ? $v->format('Y-m-d') : '';
    }

    public static function client(string $key, Customer $c, int $i)
    {
        return match ($key) {
            'sr' => $i, 'code' => $c->customer_code, 'userid' => $c->pppoe_username, 'password' => $c->pppoe_password,
            'name' => $c->name, 'email' => $c->email, 'mobile' => $c->phone, 'road_no' => $c->road_no, 'house_no' => $c->house_no,
            'address' => $c->address, 'zone' => $c->zone?->name, 'sub_zone' => $c->subZone?->name, 'box' => $c->box?->name,
            'package' => $c->package?->name, 'server' => $c->router, 'protocol' => $c->protocolType?->name,
            'speed' => $c->package ? "{$c->package->download_mbps}M/{$c->package->upload_mbps}M" : '',
            'mac' => $c->mac_address, 'mbill' => $c->package?->price, 'ex_date' => self::d($c->expiry_date),
            'con_type' => $c->connectionType?->name, 'cus_type' => $c->clientType?->name, 'b_status' => $c->billingStatus?->name,
            'r_address' => $c->r_address, 'joining' => self::d($c->connection_date), 'nid' => $c->nid, 'remarks' => $c->remarks,
            'thana' => $c->upazila?->name, 'district' => $c->district?->name, 'device' => $c->device,
            'purchase' => self::d($c->purchase_date), 'employee' => $c->assigned_employee, 'profile' => $c->profile?->name,
            'status' => $c->status === 'disconnected' ? 'Left' : ucfirst($c->status),
            default => '',
        };
    }

    public static function invoice(string $key, Invoice $inv, int $i)
    {
        $c = $inv->customer;
        return match ($key) {
            'sr' => $i, 'invoice' => $inv->invoice_no, 'month' => $inv->billing_month, 'client' => $c->name, 'mobile' => $c->phone,
            'userid' => $c->pppoe_username, 'package' => $c->package?->name, 'zone' => $c->zone?->name,
            'sub_zone' => $c->subZone?->name, 'box' => $c->box?->name,
            'amount' => $inv->amount, 'paid' => $inv->paid_amount, 'due' => $inv->due,
            'status' => ucfirst($inv->status), 'due_date' => $inv->due_date->format('Y-m-d'),
            'client_status' => $c->status === 'disconnected' ? 'Left' : ucfirst($c->status),
            default => '',
        };
    }
}
