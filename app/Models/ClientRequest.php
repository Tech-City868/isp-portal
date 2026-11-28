<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientRequest extends Model
{
    protected $fillable = ['name', 'phone', 'address', 'package_id', 'note', 'status', 'customer_id', 'reviewed_by'];

    public function package()
    {
        return $this->belongsTo(Package::class);
    }
}
