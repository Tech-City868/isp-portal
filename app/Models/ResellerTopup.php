<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResellerTopup extends Model
{
    protected $fillable = ['reseller_id', 'gateway', 'payment_id', 'merchant_invoice', 'amount', 'status', 'trx_id', 'response'];

    public function reseller()
    {
        return $this->belongsTo(Reseller::class);
    }
}
