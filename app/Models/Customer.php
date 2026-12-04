<?php

namespace App\Models;

use App\Services\ResellerBilling;
use App\Services\RouterSync;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Foundation\Auth\User as Authenticatable;
if (trait_exists(\Laravel\Sanctum\HasApiTokens::class)) {
    class_alias(\Laravel\Sanctum\HasApiTokens::class, \App\Models\CustomerSanctumTokens::class);
} else {
    trait CustomerSanctumTokens {}
}

class Customer extends Authenticatable
{
    use CustomerSanctumTokens;
protected $hidden = ['portal_password', 'pppoe_password'];

    protected $fillable = [
        'customer_code', 'name', 'phone', 'email', 'address',
        'pppoe_username', 'pppoe_password', 'package_id', 'reseller_id', 'router',
        'status', 'reseller_blocked', 'suspend_reason', 'connection_date', 'expiry_date',
        'zone_id', 'sub_zone_id', 'box_id', 'connection_type_id', 'client_type_id',
        'protocol_type_id', 'billing_status_id', 'district_id', 'upazila_id',
        'is_vip', 'is_waiver',
        'road_no', 'house_no', 'r_address', 'nid', 'remarks', 'device', 'purchase_date',
        'assigned_employee', 'mac_address', 'mac_bound', 'profile_id',
        'left_at', 'left_reason', 'extended_until', 'monthly_bill', 'billing_day',
    ];

    protected $casts = [
        'connection_date' => 'date', 'expiry_date' => 'date', 'purchase_date' => 'date',
        'left_at' => 'date', 'extended_until' => 'date',
        'reseller_blocked' => 'boolean', 'is_vip' => 'boolean', 'is_waiver' => 'boolean', 'mac_bound' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Customer $c) {
            if (! $c->exists || ! $c->isDirty('status')) {
                return;
            }

            if ($c->status === 'disconnected') {
                if (! $c->left_at) {
                    $c->left_at = today()->toDateString();
                }
            } elseif ($c->getOriginal('status') === 'disconnected') {
                $c->left_at = null;
                $c->left_reason = null;
            }

            if (! $c->isDirty('suspend_reason')) {
                $c->suspend_reason = null;
            }
        });

        static::saved(function (Customer $c) {
            $rejoined = $c->wasChanged('status') && $c->getOriginal('status') === 'disconnected';
            if ($c->reseller_id && ($c->wasRecentlyCreated || $c->wasChanged('reseller_id') || $rejoined)) {
                try {
                    ResellerBilling::chargeCustomerToday($c);
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            // Expiry date barale (renew), expiry-r karone suspend hoa client auto chalu
            if ($c->wasChanged('expiry_date') && $c->status === 'suspended' && $c->suspend_reason === 'expired'
                && (! $c->expiry_date || $c->expiry_date->gte(today()))) {
                $ok = true;
                if ($c->reseller_id) {
                    $ok = (float) Reseller::where('id', $c->reseller_id)->value('balance') > 0;
                }
                if ($ok) {
                    $c->update(['status' => 'active', 'suspend_reason' => null]);
                    return;
                }
            }

            // Router (MikroTik API) sync, queue e
            if (! $c->wasRecentlyCreated && ! $c->wasChanged(['status', 'pppoe_username', 'pppoe_password', 'package_id', 'router', 'mac_address', 'mac_bound'])) {
                return;
            }

            $kick = ! $c->wasRecentlyCreated && $c->wasChanged(['status', 'pppoe_username', 'pppoe_password', 'package_id', 'router', 'mac_bound']);
            RouterSync::queue(
                $c,
                ['kick' => $kick, 'clear_mac' => $c->wasChanged('mac_bound') && ! $c->mac_bound],
                $c->wasChanged('pppoe_username') ? $c->getOriginal('pppoe_username') : null,
                $c->wasChanged('router') ? $c->getOriginal('router') : null
            );
        });
    }

    /** Ostayi extension (grace): expiry date bodlay na, suspend thakle (expired/overdue) chalu kore dey */
    public function grantExtension(int $days): void
    {
        $this->extended_until = today()->addDays($days)->toDateString();
        $this->save();

        if ($this->status === 'suspended' && in_array($this->suspend_reason, ['expired', 'overdue'], true)) {
            $ok = true;
            if ($this->reseller_id) {
                $ok = (float) Reseller::where('id', $this->reseller_id)->value('balance') > 0;
            }
            if ($ok) {
                $this->update(['status' => 'active', 'suspend_reason' => null]);
            }
        }
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function reseller()
    {
        return $this->belongsTo(Reseller::class);
    }

    public function profile()
    {
        return $this->belongsTo(Lookup::class, 'profile_id');
    }

    public function zone()
    {
        return $this->belongsTo(Lookup::class, 'zone_id');
    }

    public function subZone()
    {
        return $this->belongsTo(Lookup::class, 'sub_zone_id');
    }

    public function box()
    {
        return $this->belongsTo(Lookup::class, 'box_id');
    }

    public function connectionType()
    {
        return $this->belongsTo(Lookup::class, 'connection_type_id');
    }

    public function clientType()
    {
        return $this->belongsTo(Lookup::class, 'client_type_id');
    }

    public function protocolType()
    {
        return $this->belongsTo(Lookup::class, 'protocol_type_id');
    }

    public function billingStatus()
    {
        return $this->belongsTo(Lookup::class, 'billing_status_id');
    }

    public function district()
    {
        return $this->belongsTo(Lookup::class, 'district_id');
    }

    public function upazila()
    {
        return $this->belongsTo(Lookup::class, 'upazila_id');
    }
}
