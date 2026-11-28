<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ClientFilter
{
    private const COLUMNS = [
        'package' => 'package_id', 'protocol_type' => 'protocol_type_id', 'zone' => 'zone_id',
        'sub_zone' => 'sub_zone_id', 'box' => 'box_id', 'client_type' => 'client_type_id',
        'connection_type' => 'connection_type_id', 'billing_status' => 'billing_status_id',
        'profile' => 'profile_id',
    ];

    private static function date(Request $r, string $key): ?string
    {
        $v = (string) $r->query($key, '');
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }

    public static function apply(Builder $q, Request $r): Builder
    {
        $term = trim((string) $r->query('q', ''));
        if ($term !== '') {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('pppoe_username', 'like', "%{$term}%")->orWhere('customer_code', 'like', "%{$term}%"));
        }

        $status = $r->query('status');
        if (in_array($status, ['active', 'suspended', 'disconnected'], true)) {
            $q->where('status', $status);
        }

        $m = $r->query('m_status');
        if ($m === 'enabled') {
            $q->where('status', 'active');
        } elseif ($m === 'disabled') {
            $q->where('status', '!=', 'active');
        }

        $router = (string) $r->query('router', '');
        if ($router !== '') {
            $q->where('router', $router);
        }

        foreach (self::COLUMNS as $key => $col) {
            $v = (string) $r->query($key, '');
            if (ctype_digit($v)) {
                $q->where($col, (int) $v);
            }
        }

        foreach (['vip' => 'is_vip', 'waiver' => 'is_waiver'] as $key => $col) {
            $v = $r->query($key);
            if ($v === 'yes') {
                $q->where($col, true);
            } elseif ($v === 'no') {
                $q->where($col, false);
            }
        }

        if ($r->query('expired') === 'yes') {
            $q->where('status', 'active')->whereNotNull('expiry_date')->where('expiry_date', '<', now()->toDateString());
        }

        if ($d = self::date($r, 'from_date')) {
            $q->where('connection_date', '>=', $d);
        }
        if ($d = self::date($r, 'to_date')) {
            $q->where('connection_date', '<=', $d);
        }
        if ($d = self::date($r, 'ex_from')) {
            $q->where('expiry_date', '>=', $d);
        }
        if ($d = self::date($r, 'ex_to')) {
            $q->where('expiry_date', '<=', $d);
        }

        return $q;
    }
}
