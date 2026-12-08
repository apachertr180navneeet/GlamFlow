<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GoodsReceiptNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'supplier_id',
        'purchase_order_id',
        'grn_number',
        'received_date',
        'total_amount',
        'notes',
        'received_by',
    ];

    protected $casts = [
        'received_date' => 'date',
    ];
}
