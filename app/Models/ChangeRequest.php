<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChangeRequest extends Model
{
    protected $fillable = ['customer_id', 'new_package_id', 'note', 'status', 'admin_note', 'reviewed_by', 'reviewed_at'];
    protected $casts = ['reviewed_at' => 'datetime'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function newPackage()
    {
        return $this->belongsTo(Package::class, 'new_package_id');
    }
}
