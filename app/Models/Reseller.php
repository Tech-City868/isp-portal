<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reseller extends Model
{
    protected $fillable = ['name', 'phone', 'email', 'address', 'password', 'balance', 'status', 'auto_pay'];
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
}
