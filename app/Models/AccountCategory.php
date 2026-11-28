<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountCategory extends Model
{
    protected $fillable = ['type', 'name', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];
}
