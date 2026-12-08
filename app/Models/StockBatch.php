<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'product_id',
        'variant_id',
        'batch_number',
        'expiry_date',
        'unit_cost',
        'initial_qty',
        'remaining_qty',
        'received_at',
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'unit_cost' => 'decimal:2',
        'initial_qty' => 'decimal:3',
        'remaining_qty' => 'decimal:3',
        'received_at' => 'datetime',
    ];
}
