<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResellerTransaction extends Model
{
    protected $fillable = ['reseller_id', 'type', 'amount', 'balance_after', 'method', 'reference', 'note', 'created_by'];

    public function reseller()
    {
        return $this->belongsTo(Reseller::class);
    }
}
