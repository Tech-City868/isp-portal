<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = ['expense_date', 'category_id', 'amount', 'method', 'paid_to', 'reference', 'note', 'created_by'];
    protected $casts = ['expense_date' => 'date'];

    public function category()
    {
        return $this->belongsTo(AccountCategory::class, 'category_id');
    }
}
