<?php

namespace App\Models;

use App\Services\RadiusSync;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected $fillable = ['name', 'download_mbps', 'upload_mbps', 'price', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn (Package $p) => RadiusSync::package($p));
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }
}
