<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoyaltyConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'points_per_100',
        'currency_per_point',
        'min_redeem_points',
        'expiry_days',
        'referral_bonus_points',
        'is_active',
    ];

    protected $casts = [
        'points_per_100' => 'decimal:2',
        'currency_per_point' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}
