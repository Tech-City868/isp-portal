<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Income extends Model
{
    protected $fillable = ['income_date', 'category_id', 'type', 'amount', 'method', 'reference', 'customer_id', 'note', 'created_by'];
    protected $casts = ['income_date' => 'date'];

    public function category()
    {
        return $this->belongsTo(AccountCategory::class, 'category_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
