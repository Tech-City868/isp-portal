<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralRedemption extends Model
{
    protected $table = 'referral_redemptions';

    protected $fillable = [
        'customer_id',
        'type',
        'points_used',
        'discount_amount',
        'reference_code',
        'status',
        'notes',
    ];

    protected $casts = [
        'points_used' => 'decimal:2',
        'discount_amount' => 'decimal:2',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
