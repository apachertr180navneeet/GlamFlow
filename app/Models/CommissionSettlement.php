<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommissionSettlement extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'staff_id',
        'settlement_number',
        'period_start',
        'period_end',
        'total_amount',
        'status',
        'settled_at',
        'settled_by',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'total_amount' => 'decimal:2',
        'settled_at' => 'datetime',
    ];
}
