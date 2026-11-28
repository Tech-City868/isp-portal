<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceDiscount extends Model
{
    protected $fillable = ['invoice_id', 'customer_id', 'amount', 'reason', 'given_by'];
}
