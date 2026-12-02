<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Reseller extends Model
{
    protected $fillable = ['name', 'phone', 'email', 'address', 'router_id', 'password', 'balance', 'status', 'auto_pay'];
    protected $hidden = ['password'];
    protected $casts = ['auto_pay' => 'boolean', 'balance' => 'float'];

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    public function transactions()
    {
        return $this->hasMany(ResellerTransaction::class);
    }

    public function router()
    {
        return $this->belongsTo(MikrotikServer::class, 'router_id');
    }

    public function getRouterNameAttribute(): string
    {
        if ($this->relationLoaded('router') && $this->router) {
            return (string) ($this->router->name ?? $this->router->ip ?? ('#' . $this->router_id));
        }
        if (! $this->router_id) {
            return 'Default / Any';
        }
        $row = DB::table('mikrotik_servers')->where('id', $this->router_id)->first();
        return $row ? (string) ($row->name ?? $row->ip ?? ('#' . $this->router_id)) : ('#' . $this->router_id);
    }
}
