<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommissionSlab extends Model
{
    use HasFactory;

    protected $fillable = [
        'commission_rule_id',
        'min_amount',
        'max_amount',
        'percentage',
    ];

    protected $casts = [
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'percentage' => 'decimal:2',
    ];
}
