<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FundRequest extends Model
{
    protected $fillable = ['reseller_id', 'method', 'amount', 'trx_id', 'sender_number', 'note', 'status', 'admin_note', 'reviewed_by', 'reviewed_at'];
    protected $casts = ['reviewed_at' => 'datetime'];

    public function reseller()
    {
        return $this->belongsTo(Reseller::class);
    }
}
