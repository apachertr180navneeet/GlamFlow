<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoyaltyTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'customer_id',
        'transaction_type',
        'points',
        'balance_after',
        'reference_type',
        'reference_id',
        'expires_at',
    ];

    protected $casts = ['expires_at' => 'date'];
}
