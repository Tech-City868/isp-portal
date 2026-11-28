<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnlinePayment extends Model
{
    protected $fillable = ['customer_id', 'invoice_id', 'gateway', 'payment_id', 'merchant_invoice', 'amount', 'status', 'trx_id', 'response'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
