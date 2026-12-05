<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralCode extends Model
{
    protected $table = 'referral_codes';

    protected $fillable = [
        'customer_id',
        'code',
        'total_invites',
        'successful_referrals',
        'available_points',
        'lifetime_earned',
        'lifetime_redeemed',
    ];

    protected $casts = [
        'total_invites' => 'integer',
        'successful_referrals' => 'integer',
        'available_points' => 'decimal:2',
        'lifetime_earned' => 'decimal:2',
        'lifetime_redeemed' => 'decimal:2',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class, 'referrer_customer_id', 'customer_id');
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(ReferralRedemption::class, 'customer_id', 'customer_id');
    }
}
