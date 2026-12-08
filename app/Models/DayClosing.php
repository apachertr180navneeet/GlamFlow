<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DayClosing extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'closing_date',
        'opening_cash',
        'cash_sales',
        'upi_sales',
        'card_sales',
        'bank_sales',
        'cash_refunds',
        'expected_cash',
        'actual_cash',
        'variance_amount',
        'status',
        'notes',
        'closed_by',
        'closed_at',
    ];

    protected $casts = [
        'closing_date' => 'date',
        'opening_cash' => 'decimal:2',
        'cash_sales' => 'decimal:2',
        'upi_sales' => 'decimal:2',
        'card_sales' => 'decimal:2',
        'bank_sales' => 'decimal:2',
        'cash_refunds' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'actual_cash' => 'decimal:2',
        'variance_amount' => 'decimal:2',
        'closed_at' => 'datetime',
    ];
}
