<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = ['customer_id', 'invoice_no', 'billing_month', 'amount', 'paid_amount', 'discount', 'status', 'due_date'];
    protected $casts = ['due_date' => 'date'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function getDueAttribute(): float
    {
        return round((float) $this->amount - (float) $this->paid_amount, 2);
    }
}
