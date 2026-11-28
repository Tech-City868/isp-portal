<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientSchedule extends Model
{
    protected $fillable = ['customer_id', 'action', 'package_id', 'run_on', 'status', 'source', 'note', 'created_by', 'applied_at', 'result'];
    protected $casts = ['run_on' => 'date', 'applied_at' => 'datetime'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }
}
